import type { ReactNode } from 'react'
import type { Album } from '../../api/player'
import { AlbumLinks } from './AlbumLinks'
import styles from './AlbumRow.module.css'

type Props = {
  album: Album
  /** What the player can do with the album */
  action?: ReactNode
}

export function AlbumRow({ album, action }: Props) {
  return (
    <li className={styles.row}>
      <span className={styles.name}>{album.name}</span>
      <AlbumLinks album={album} />
      {action}
    </li>
  )
}
