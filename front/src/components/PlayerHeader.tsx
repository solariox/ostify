import type { Player } from '../api/player'

export function PlayerHeader({ player }: { player: Player }) {
  return (
    <header className="player">
      {player.avatarUrl && <img src={player.avatarUrl} alt="" width="48" height="48" />}
      <h1>{player.name}</h1>
      {/* Plain link: this page is served by Symfony, not by React Router */}
      <a href="/logout">Log out</a>
    </header>
  )
}
