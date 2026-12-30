import type { Album } from '../api/player'

export function AlbumLinks({ album }: { album: Album }) {
  return (
    <>
      <a href={album.url} target="_blank" rel="noreferrer" aria-label={`${album.name} on the web player`}>
        Web player
      </a>
      <a href={album.uri} aria-label={`${album.name} in the Spotify app`}>
        Spotify app
      </a>
    </>
  )
}
