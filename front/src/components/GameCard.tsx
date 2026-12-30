import type { GameSoundtracks } from '../api/player'

export function GameCard({ game, albums }: GameSoundtracks) {
  return (
    <article className="game">
      <h2>{game.name}</h2>
      {albums.length === 0 ? (
        <p>No soundtrack found.</p>
      ) : (
        <ul>
          {albums.map((album) => (
            <li key={album.uri}>
              <span>{album.name}</span>
              <a href={album.url} target="_blank" rel="noreferrer" aria-label={`${album.name} on the web player`}>
                Web player
              </a>
              <a href={album.uri} aria-label={`${album.name} in the Spotify app`}>
                Spotify app
              </a>
            </li>
          ))}
        </ul>
      )}
    </article>
  )
}
