import { useDiscoveries } from '../api/player'
import { AlbumLinks } from '../components/AlbumLinks'
import { ErrorMessage } from '../components/ErrorMessage'
import { usePlayerContext } from '../usePlayerContext'

export function DiscoverPage() {
  const { spotifyLinked } = usePlayerContext()
  const { data: discoveries, isPending, refetch } = useDiscoveries(spotifyLinked)

  if (!spotifyLinked) {
    return <p>Link Spotify to find the games whose music you like, but which you do not own.</p>
  }

  if (isPending) {
    return <p aria-busy="true">Looking for games…</p>
  }

  if (!discoveries) {
    return <ErrorMessage onRetry={refetch}>Steam or Spotify is unavailable for now.</ErrorMessage>
  }

  if (discoveries.length === 0) {
    return <p>You already own every game whose soundtrack you listen to.</p>
  }

  return (
    <section className="games">
      <p>You like the music of these games, but they are not in your Steam library.</p>
      {discoveries.map(({ gameName, album }) => (
        <article className="game" key={album.uri}>
          <header>
            {album.imageUrl && <img className="cover" src={album.imageUrl} alt="" loading="lazy" />}
            <div>
              <h2>{gameName}</h2>
              <p>{album.name}</p>
            </div>
          </header>
          <p className="links">
            <a
              href={`https://store.steampowered.com/search/?term=${encodeURIComponent(gameName)}`}
              target="_blank"
              rel="noreferrer"
              aria-label={`Search ${gameName} on Steam`}
            >
              Search on Steam
            </a>
            <AlbumLinks album={album} />
          </p>
        </article>
      ))}
    </section>
  )
}
