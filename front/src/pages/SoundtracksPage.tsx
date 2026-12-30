import { useSoundtracks } from '../api/player'
import { AddAllButton } from '../components/AddAllButton'
import { ErrorMessage } from '../components/ErrorMessage'
import { GameCard } from '../components/GameCard'
import { usePlayerContext } from '../usePlayerContext'

export function SoundtracksPage() {
  const { spotifyLinked } = usePlayerContext()
  const { data, isPending, isFetchNextPageError, refetch, hasNextPage, fetchNextPage, isFetchingNextPage } =
    useSoundtracks()

  if (isPending) {
    return <p aria-busy="true">Looking for soundtracks…</p>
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
    <section className="games">
      <p>
        {soundtracks.length} of {total} games
      </p>
      {spotifyLinked && <AddAllButton soundtracks={soundtracks} />}
      {soundtracks.map((result) => (
        <GameCard key={result.game.id} {...result} canSave={spotifyLinked} />
      ))}
      {isFetchNextPageError && <p role="alert">The next games could not be loaded.</p>}
      {hasNextPage && (
        <button type="button" disabled={isFetchingNextPage} onClick={() => fetchNextPage()}>
          {isFetchingNextPage ? 'Loading…' : 'Show more games'}
        </button>
      )}
    </section>
  )
}
