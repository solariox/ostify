import { Navigate, NavLink, Outlet } from 'react-router'
import { ApiError } from '../api/client'
import { usePlayer } from '../api/player'
import { ErrorMessage } from './ErrorMessage'
import { PlayerHeader } from './PlayerHeader'
import { SpotifyAccount } from './SpotifyAccount'

/** Shows the nested route to logged-in players, and sends the others to the login page. */
export function RequirePlayer() {
  const { data: player, error, isPending, refetch } = usePlayer()

  if (isPending) {
    return <main aria-busy="true">Loading…</main>
  }

  if (error instanceof ApiError && error.status === 401) {
    return <Navigate to="/login" replace />
  }

  if (!player) {
    return (
      <main>
        <ErrorMessage onRetry={refetch}>Your Steam profile could not be loaded.</ErrorMessage>
      </main>
    )
  }

  return (
    <main>
      <PlayerHeader player={player} />
      <SpotifyAccount linked={player.spotifyLinked} />
      <nav>
        <NavLink to="/">My games</NavLink>
        <NavLink to="/discover">Games to discover</NavLink>
      </nav>
      <Outlet context={player} />
    </main>
  )
}
