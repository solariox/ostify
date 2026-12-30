import { useInfiniteQuery, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { getJson, send } from './client'

export type Player = {
  steamId: string
  name: string
  avatarUrl: string | null
  spotifyLinked: boolean
}

export type Game = {
  id: string
  name: string
  playtimeMinutes: number
  imageUrl: string | null
}

export type Album = {
  uri: string
  name: string
  url: string
  imageUrl: string | null
}

export type SoundtrackStatus = 'in_library' | 'listened' | 'missing' | 'not_found'

export type GameSoundtracks = {
  game: Game
  status: SoundtrackStatus
  albums: { album: Album; saved: boolean; listened: boolean }[]
}

export type SoundtrackPage = {
  items: GameSoundtracks[]
  total: number
  nextPage: number | null
}

export type Discovery = {
  gameName: string
  album: Album
}

export function usePlayer() {
  return useQuery({
    queryKey: ['me'],
    queryFn: ({ signal }) => getJson<Player>('/api/me', signal),
  })
}

export function useSoundtracks() {
  return useInfiniteQuery({
    queryKey: ['me', 'soundtracks'],
    queryFn: ({ pageParam, signal }) => getJson<SoundtrackPage>(`/api/me/soundtracks?page=${pageParam}`, signal),
    initialPageParam: 1,
    getNextPageParam: (lastPage) => lastPage.nextPage,
  })
}

export function useDiscoveries(enabled: boolean) {
  return useQuery({
    queryKey: ['me', 'discoveries'],
    queryFn: ({ signal }) => getJson<Discovery[]>('/api/me/discoveries', signal),
    enabled,
  })
}

export function useSaveAlbums() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (uris: string[]) => send('POST', '/api/me/library', { uris }),
    // Waits for the fresh list, so that the button stays disabled until the new status shows
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['me', 'soundtracks'] }),
  })
}

export function useUnlinkSpotify() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: () => send('DELETE', '/api/me/spotify'),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['me'] }),
  })
}
