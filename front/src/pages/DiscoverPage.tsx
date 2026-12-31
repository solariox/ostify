import { useDiscoveries } from '../api/player'
import { Loading } from '../components/atoms/Loading'
import { ErrorMessage } from '../components/molecules/ErrorMessage'
import { DiscoveryRow } from '../components/organisms/DiscoveryRow'
import { ListLayout } from '../components/templates/ListLayout'
import { usePlayerContext } from '../routing/usePlayerContext'

export function DiscoverPage() {
  const { spotifyLinked } = usePlayerContext()
  const { data: discoveries, isPending, refetch } = useDiscoveries(spotifyLinked)

  if (!spotifyLinked) {
    return <p>Link Spotify to find the games whose music you like, but which you do not own.</p>
  }

  if (isPending) {
    return <Loading>Looking for games…</Loading>
  }

  if (!discoveries) {
    return <ErrorMessage onRetry={refetch}>Steam or Spotify is unavailable for now.</ErrorMessage>
  }

  if (discoveries.length === 0) {
    return <p>You already own every game whose soundtrack you listen to.</p>
  }

  return (
    <ListLayout
      title="Games to discover"
      lead="You like the music of these games, but they are not in your Steam library."
    >
      {discoveries.map((discovery) => (
        <DiscoveryRow key={discovery.album.uri} {...discovery} />
      ))}
    </ListLayout>
  )
}
