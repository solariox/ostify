import { useSaveAlbums, type GameSoundtracks } from '../api/player'

// The API refuses more in one call
const MAX_ALBUMS = 100

/** Adds one album per game: the first one, which is the best match. */
export function AddAllButton({ soundtracks }: { soundtracks: GameSoundtracks[] }) {
  const save = useSaveAlbums()

  const uris = soundtracks
    .filter(({ status }) => status === 'listened' || status === 'missing')
    .flatMap(({ albums }) => albums.slice(0, 1).map(({ album }) => album.uri))
    .slice(0, MAX_ALBUMS)

  if (uris.length === 0) {
    return null
  }

  return (
    <div>
      <button type="button" disabled={save.isPending} onClick={() => save.mutate(uris)}>
        {save.isPending ? 'Adding…' : `Add the ${uris.length} missing soundtracks below`}
      </button>
      {save.isError && <p role="alert">Spotify did not save them all. Please try again.</p>}
    </div>
  )
}
