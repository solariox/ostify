import type { Album } from '../../api/player'
import { ExternalLink } from '../atoms/ExternalLink'

export function AlbumLinks({ album }: { album: Album }) {
  return (
    <>
      <ExternalLink href={album.url} label={`${album.name} on the web player`}>
        Web player
      </ExternalLink>
      <a href={album.uri} aria-label={`${album.name} in the Spotify app`}>
        Spotify app
      </a>
    </>
  )
}
