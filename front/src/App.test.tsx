import { QueryClientProvider } from '@tanstack/react-query'
import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router'
import { describe, expect, it, vi } from 'vitest'
import { App } from './App'
import type { GameSoundtracks, Player, SoundtrackPage, SoundtrackStatus } from './api/player'
import { createQueryClient } from './api/queryClient'

type Answer = { status?: number; body?: unknown }

const player: Player = { steamId: '1', name: 'Gordon', avatarUrl: null, spotifyLinked: true }

function soundtrack(name: string, status: SoundtrackStatus): GameSoundtracks {
  const album = {
    uri: `spotify:album:${name}`,
    name: `${name} OST`,
    url: `https://example.com/${name}`,
    imageUrl: null,
  }

  return {
    game: { id: name, name, playtimeMinutes: 90, imageUrl: null },
    status,
    albums: status === 'not_found' ? [] : [{ album, saved: status === 'in_library', listened: status === 'listened' }],
  }
}

function page(items: GameSoundtracks[], nextPage: number | null = null): SoundtrackPage {
  return { items, total: items.length, nextPage }
}

/** Answers the API calls of the app, and records the ones that change something. */
function renderApp(answers: Record<string, Answer>, url = '/') {
  const calls: { method: string; url: string; body: unknown }[] = []
  vi.stubGlobal('fetch', async (input: string, init: RequestInit = {}) => {
    const method = init.method ?? 'GET'
    const answer = answers[method === 'GET' ? input : `${method} ${input}`]
    if (!answer) throw new Error(`Unexpected call to ${method} ${input}`)
    if (method !== 'GET') {
      calls.push({ method, url: input, body: typeof init.body === 'string' ? JSON.parse(init.body) : undefined })
    }
    const status = answer.status ?? 200
    return new Response(status === 204 ? null : JSON.stringify(answer.body ?? {}), { status })
  })

  const queryClient = createQueryClient()
  queryClient.setDefaultOptions({ queries: { ...queryClient.getDefaultOptions().queries, retryDelay: 0 } })

  render(
    <QueryClientProvider client={queryClient}>
      <MemoryRouter initialEntries={[url]}>
        <App />
      </MemoryRouter>
    </QueryClientProvider>,
  )

  return calls
}

describe('login', () => {
  it('sends visitors to the login page', async () => {
    renderApp({ '/api/me': { status: 401 } })

    expect(await screen.findByRole('link', { name: 'Sign in through Steam' })).toHaveAttribute('href', '/steam/login')
  })

  it('explains that Steam refused the login', () => {
    renderApp({}, '/login?error=steam')

    expect(screen.getByRole('alert')).toHaveTextContent('Steam did not confirm your login')
  })
})

describe('my games', () => {
  it('shows the soundtracks of each game', async () => {
    renderApp({
      '/api/me': { body: player },
      '/api/me/soundtracks?page=1': {
        body: page([soundtrack('Celeste', 'in_library'), soundtrack('Rust', 'not_found')]),
      },
    })

    expect(await screen.findByRole('heading', { name: 'Celeste' })).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Gordon' })).toBeInTheDocument()
    expect(screen.getByText('In your library')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Celeste OST on the web player' })).toHaveAttribute(
      'href',
      'https://example.com/Celeste',
    )
    expect(screen.getByText('No soundtrack found')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /^Add/ })).not.toBeInTheDocument()
  })

  it('adds a soundtrack to Spotify, then shows it in the library', async () => {
    const answers: Record<string, Answer> = {
      '/api/me': { body: player },
      '/api/me/soundtracks?page=1': { body: page([soundtrack('Celeste', 'listened')]) },
      'POST /api/me/library': { status: 204 },
    }
    const calls = renderApp(answers)
    const button = await screen.findByRole('button', { name: 'Add Celeste OST to Spotify' })

    answers['/api/me/soundtracks?page=1'] = { body: page([soundtrack('Celeste', 'in_library')]) }
    await userEvent.click(button)

    expect(await screen.findByText('In your library')).toBeInTheDocument()
    expect(calls).toEqual([{ method: 'POST', url: '/api/me/library', body: { uris: ['spotify:album:Celeste'] } }])
  })

  it('adds all the missing soundtracks at once', async () => {
    const calls = renderApp({
      '/api/me': { body: player },
      '/api/me/soundtracks?page=1': {
        body: page([
          soundtrack('Celeste', 'listened'),
          soundtrack('Hades', 'in_library'),
          soundtrack('Portal', 'missing'),
          soundtrack('Rust', 'not_found'),
        ]),
      },
      'POST /api/me/library': { status: 204 },
    })

    await userEvent.click(await screen.findByRole('button', { name: 'Add the 2 missing soundtracks below' }))

    expect(calls[0]?.body).toEqual({ uris: ['spotify:album:Celeste', 'spotify:album:Portal'] })
  })

  it('says when Spotify did not save the soundtrack', async () => {
    renderApp({
      '/api/me': { body: player },
      '/api/me/soundtracks?page=1': { body: page([soundtrack('Celeste', 'missing')]) },
      'POST /api/me/library': { status: 503 },
    })

    await userEvent.click(await screen.findByRole('button', { name: 'Add Celeste OST to Spotify' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('Spotify did not save it')
  })

  it('loads more games on demand', async () => {
    renderApp({
      '/api/me': { body: player },
      '/api/me/soundtracks?page=1': { body: page([soundtrack('Celeste', 'missing')], 2) },
      '/api/me/soundtracks?page=2': { body: page([soundtrack('Hades', 'missing')]) },
    })

    await userEvent.click(await screen.findByRole('button', { name: 'Show more games' }))

    expect(await screen.findByRole('heading', { name: 'Hades' })).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Celeste' })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Show more games' })).not.toBeInTheDocument()
  })

  it('lets the player try again when Spotify is down', async () => {
    const answers: Record<string, Answer> = {
      '/api/me': { body: player },
      '/api/me/soundtracks?page=1': { status: 503 },
    }
    renderApp(answers)
    expect(await screen.findByRole('alert')).toHaveTextContent('Steam or Spotify is unavailable')

    answers['/api/me/soundtracks?page=1'] = { body: page([soundtrack('Celeste', 'missing')]) }
    await userEvent.click(screen.getByRole('button', { name: 'Try again' }))

    expect(await screen.findByRole('heading', { name: 'Celeste' })).toBeInTheDocument()
  })
})

describe('Spotify account', () => {
  const visitor = {
    '/api/me': { body: { ...player, spotifyLinked: false } },
    '/api/me/soundtracks?page=1': { body: page([soundtrack('Celeste', 'missing')]) },
  }

  it('sends players from localhost to an address Spotify accepts', async () => {
    renderApp(visitor)

    expect(await screen.findByRole('link', { name: /continue on/ })).toHaveAttribute('href', 'http://127.0.0.1:3000/')
    expect(await screen.findByRole('heading', { name: 'Celeste' })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /^Add/ })).not.toBeInTheDocument()
  })

  it('offers to link Spotify, and says when it failed', async () => {
    vi.stubGlobal('location', new URL('https://127.0.0.1/'))
    renderApp(visitor, '/?spotify=error')

    expect(await screen.findByRole('link', { name: 'Link Spotify' })).toHaveAttribute('href', '/spotify/login')
    expect(screen.getByRole('alert')).toHaveTextContent('Spotify could not be linked')
  })
})

describe('games to discover', () => {
  it('shows the games the player only knows by their music', async () => {
    const { album } = soundtrack('Hades', 'listened').albums[0]!
    renderApp(
      { '/api/me': { body: player }, '/api/me/discoveries': { body: [{ gameName: 'Hades II', album }] } },
      '/discover',
    )

    const card = (await screen.findByRole('heading', { name: 'Hades II' })).closest('article')!
    expect(within(card).getByRole('link', { name: 'Search Hades II on Steam' })).toHaveAttribute(
      'href',
      'https://store.steampowered.com/search/?term=Hades%20II',
    )
  })
})
