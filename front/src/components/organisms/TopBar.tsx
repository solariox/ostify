import type { Player } from '../../api/player'
import { Avatar } from '../atoms/Avatar'
import { Navigation } from '../molecules/Navigation'
import styles from './TopBar.module.css'

export function TopBar({ player }: { player: Player }) {
  return (
    <header className={styles.bar}>
      <span className={styles.brand}>Ostify</span>
      <Navigation />
      <div className={styles.account}>
        {player.avatarUrl && <Avatar src={player.avatarUrl} />}
        <span>{player.name}</span>
        {/* Plain link: this page is served by Symfony, not by React Router */}
        <a href="/logout">Log out</a>
      </div>
    </header>
  )
}
