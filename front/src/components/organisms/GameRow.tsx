import type { ComponentProps } from 'react'
import { useSaveAlbums, type GameSoundtracks, type SoundtrackStatus } from '../../api/player'
import { Alert } from '../atoms/Alert'
import { Button } from '../atoms/Button'
import type { Cover } from '../atoms/Cover'
import { AlbumRow } from '../molecules/AlbumRow'
import { Row } from '../molecules/Row'
import styles from './GameRow.module.css'

const STATUSES: Record<SoundtrackStatus, { label: string; cover: ComponentProps<typeof Cover>['state'] }> = {
  in_library: { label: 'In your library', cover: 'owned' },
  listened: { label: 'You listen to it, but did not save it', cover: 'shades' },
  missing: { label: 'Not in your library', cover: 'missing' },
  not_found: { label: 'No soundtrack found', cover: 'shades' },
}

type Props = GameSoundtracks & { canSave: boolean }

export function GameRow({ game, status, albums, canSave }: Props) {
  const save = useSaveAlbums()
  const { label, cover } = STATUSES[status]
  const [best, ...others] = albums

  const renderAlbum = ({ album, saved }: GameSoundtracks['albums'][number]) => (
    <AlbumRow
      key={album.uri}
      album={album}
      action={
        canSave &&
        !saved && (
          <Button
            variant="quietAdd"
            disabled={save.isPending}
            aria-label={`Add ${album.name} to Spotify`}
            onClick={() => save.mutate([album.uri])}
          >
            Add to library
          </Button>
        )
      }
    />
  )

  return (
    <Row title={game.name} cover={{ src: best?.album.imageUrl ?? game.imageUrl, state: cover }}>
      <p className={styles.facts}>
        {label}
        {game.playtimeMinutes > 0 && `, ${formatPlaytime(game.playtimeMinutes)} played`}
      </p>
      {best && <ul className={styles.albums}>{renderAlbum(best)}</ul>}
      {others.length > 0 && (
        <details className={styles.more}>
          <summary>{others.length === 1 ? '1 other album' : `${others.length} other albums`}</summary>
          <ul className={styles.albums}>{others.map(renderAlbum)}</ul>
        </details>
      )}
      {save.isError && <Alert>Spotify did not save it. Please try again.</Alert>}
    </Row>
  )
}

function formatPlaytime(minutes: number) {
  return minutes < 60 ? `${minutes} min` : `${Math.round(minutes / 60)} h`
}
