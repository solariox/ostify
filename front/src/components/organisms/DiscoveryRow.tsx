import type { Discovery } from '../../api/player'
import { ExternalLink } from '../atoms/ExternalLink'
import { AlbumLinks } from '../molecules/AlbumLinks'
import { Row } from '../molecules/Row'
import styles from './DiscoveryRow.module.css'

export function DiscoveryRow({ gameName, album }: Discovery) {
  return (
    <Row title={gameName} cover={{ src: album.imageUrl, state: 'owned' }}>
      <p>{album.name}</p>
      <p className={styles.links}>
        <ExternalLink
          href={`https://store.steampowered.com/search/?term=${encodeURIComponent(gameName)}`}
          label={`Search ${gameName} on Steam`}
        >
          Search on Steam
        </ExternalLink>
        <AlbumLinks album={album} />
      </p>
    </Row>
  )
}
