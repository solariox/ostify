import { useSoundtracks } from '../api/player'
import { ErrorMessage } from '../components/ErrorMessage'
import { GameCard } from '../components/GameCard'

export function SoundtracksPage() {
  const { data: soundtracks, isPending, isError, refetch } = useSoundtracks()

  if (isPending) {
    return <p aria-busy="true">Looking for soundtracks…</p>
  }

  if (isError) {
    return <ErrorMessage onRetry={refetch}>Steam or Spotify is unavailable for now.</ErrorMessage>
  }

  if (soundtracks.length === 0) {
    return <p>No game found. Are the game details of your Steam profile public?</p>
  }

  return (
    <section className="games">
      {soundtracks.map((result, index) => (
        <GameCard key={`${index}-${result.game.name}`} {...result} />
      ))}
    </section>
  )
}
