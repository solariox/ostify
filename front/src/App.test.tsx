import { QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router'
import { describe, expect, it, vi } from 'vitest'
import { App } from './App'
import { createQueryClient } from './api/queryClient'

type Answer = { status?: number; body?: unknown }

const player = { steamId: '1', name: 'Gordon', avatarUrl: null }

/** Answers the API calls of the app, one URL at a time. */
function renderApp(answers: Record<string, Answer>, url = '/') {
  vi.stubGlobal('fetch', async (input: string) => {
    const answer = answers[input]
    if (!answer) throw new Error(`Unexpected call to ${input}`)
    return new Response(JSON.stringify(answer.body ?? {}), { status: answer.status ?? 200 })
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
}

describe('App', () => {
  it('sends visitors to the login page', async () => {
    renderApp({ '/api/me': { status: 401 } })

    expect(await screen.findByRole('link', { name: 'Sign in through Steam' })).toHaveAttribute('href', '/steam/login')
  })

  it('explains that Steam refused the login', () => {
    renderApp({}, '/login?error=steam')

    expect(screen.getByRole('alert')).toHaveTextContent('Steam did not confirm your login')
  })

  it('shows the soundtracks of each game', async () => {
    renderApp({
      '/api/me': { body: player },
      '/api/me/soundtracks': {
        body: [
          { game: { name: 'Celeste' }, albums: [{ name: 'Celeste OST', url: 'https://example.com/1', uri: 'spotify:album:1' }] },
          { game: { name: 'Rust' }, albums: [] },
        ],
      },
    })

    expect(await screen.findByRole('heading', { name: 'Celeste' })).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Gordon' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Celeste OST on the web player' })).toHaveAttribute('href', 'https://example.com/1')
    expect(screen.getByText('No soundtrack found.')).toBeInTheDocument()
  })

  it('lets the player try again when Spotify is down', async () => {
    const answers: Record<string, Answer> = {
      '/api/me': { body: player },
      '/api/me/soundtracks': { status: 503 },
    }
    renderApp(answers)
    expect(await screen.findByRole('alert')).toHaveTextContent('Steam or Spotify is unavailable')

    answers['/api/me/soundtracks'] = { body: [{ game: { name: 'Celeste' }, albums: [] }] }
    await userEvent.click(screen.getByRole('button', { name: 'Try again' }))

    expect(await screen.findByRole('heading', { name: 'Celeste' })).toBeInTheDocument()
  })
})
