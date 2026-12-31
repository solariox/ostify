import { useSaveAlbums, type GameSoundtracks } from '../../api/player'
import { Alert } from '../atoms/Alert'
import { Button } from '../atoms/Button'

// The API refuses more in one call
const MAX_ALBUMS = 100

/** Adds one album per game: the first one, which is the best match. */
export function AddMissingSoundtracks({ soundtracks }: { soundtracks: GameSoundtracks[] }) {
  const save = useSaveAlbums()

  const uris = soundtracks
    .filter(({ status }) => status === 'listened' || status === 'missing')
    .flatMap(({ albums }) => albums.slice(0, 1).map(({ album }) => album.uri))
    .slice(0, MAX_ALBUMS)

  if (uris.length === 0) {
    return null
  }

  const label = uris.length === 1 ? 'Add the missing soundtrack' : `Add the ${uris.length} missing soundtracks`

  return (
    <>
      <Button variant="add" disabled={save.isPending} onClick={() => save.mutate(uris)}>
        {save.isPending ? 'Adding…' : label}
      </Button>
      {save.isError && <Alert>Spotify did not save them all. Please try again.</Alert>}
    </>
  )
}
