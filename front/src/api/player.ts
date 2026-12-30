import { useQuery } from '@tanstack/react-query'
import { getJson } from './client'

export type Player = {
  steamId: string
  name: string
  avatarUrl: string | null
}

export type Album = {
  name: string
  url: string
  uri: string
}

export type GameSoundtracks = {
  game: { name: string }
  albums: Album[]
}

export function usePlayer() {
  return useQuery({
    queryKey: ['me'],
    queryFn: ({ signal }) => getJson<Player>('/api/me', signal),
  })
}

export function useSoundtracks() {
  return useQuery({
    queryKey: ['me', 'soundtracks'],
    queryFn: ({ signal }) => getJson<GameSoundtracks[]>('/api/me/soundtracks', signal),
  })
}
