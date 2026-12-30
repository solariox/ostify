import { useSaveAlbums, type GameSoundtracks, type SoundtrackStatus } from '../api/player'
import { AlbumLinks } from './AlbumLinks'

const STATUS_LABELS: Record<SoundtrackStatus, string> = {
  in_library: 'In your library',
  listened: 'You listen to it, but did not save it',
  missing: 'Not in your library',
  not_found: 'No soundtrack found',
}

type Props = GameSoundtracks & { canSave: boolean }

export function GameCard({ game, status, albums, canSave }: Props) {
  const save = useSaveAlbums()

  return (
    <article className="game">
      <header>
        {game.imageUrl && (
          // Some games have no picture at this address
          <img src={game.imageUrl} alt="" loading="lazy" onError={(event) => (event.currentTarget.hidden = true)} />
        )}
        <div>
          <h2>{game.name}</h2>
          {game.playtimeMinutes > 0 && <p>{formatPlaytime(game.playtimeMinutes)} played</p>}
          <p className={`status ${status}`}>{STATUS_LABELS[status]}</p>
        </div>
      </header>
      {albums.length > 0 && (
        <ul>
          {albums.map(({ album, saved }) => (
            <li key={album.uri}>
              <span>{album.name}</span>
              <AlbumLinks album={album} />
              {canSave && !saved && (
                <button
                  type="button"
                  disabled={save.isPending}
                  aria-label={`Add ${album.name} to Spotify`}
                  onClick={() => save.mutate([album.uri])}
                >
                  Add
                </button>
              )}
            </li>
          ))}
        </ul>
      )}
      {save.isError && <p role="alert">Spotify did not save it. Please try again.</p>}
    </article>
  )
}

function formatPlaytime(minutes: number) {
  return minutes < 60 ? `${minutes} min` : `${Math.round(minutes / 60)} h`
}
