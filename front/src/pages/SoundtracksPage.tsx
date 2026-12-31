import { useSoundtracks } from '../api/player'
import { Alert } from '../components/atoms/Alert'
import { Button } from '../components/atoms/Button'
import { Loading } from '../components/atoms/Loading'
import { ErrorMessage } from '../components/molecules/ErrorMessage'
import { AddMissingSoundtracks } from '../components/organisms/AddMissingSoundtracks'
import { GameRow } from '../components/organisms/GameRow'
import { ListLayout } from '../components/templates/ListLayout'
import { usePlayerContext } from '../routing/usePlayerContext'

export function SoundtracksPage() {
  const { spotifyLinked } = usePlayerContext()
  const { data, isPending, isFetchNextPageError, refetch, hasNextPage, fetchNextPage, isFetchingNextPage } =
    useSoundtracks()

  if (isPending) {
    return <Loading>Looking for soundtracks…</Loading>
  }

  if (!data) {
    return <ErrorMessage onRetry={refetch}>Steam or Spotify is unavailable for now.</ErrorMessage>
  }

  const soundtracks = data.pages.flatMap((page) => page.items)
  const total = data.pages[0]?.total ?? 0

  if (soundtracks.length === 0) {
    return <p>No game found. Are the game details of your Steam profile public?</p>
  }

  return (
    <ListLayout
      title="Soundtracks of your games"
      lead={`Showing ${soundtracks.length} of your ${total} games.`}
      action={spotifyLinked && <AddMissingSoundtracks soundtracks={soundtracks} />}
      footer={
        hasNextPage && (
          <>
            {isFetchNextPageError && <Alert>The next games could not be loaded.</Alert>}
            <Button disabled={isFetchingNextPage} onClick={() => void fetchNextPage()}>
              {isFetchingNextPage ? 'Loading…' : 'Show more games'}
            </Button>
          </>
        )
      }
    >
      {soundtracks.map((result) => (
        <GameRow key={result.game.id} {...result} canSave={spotifyLinked} />
      ))}
    </ListLayout>
  )
}
