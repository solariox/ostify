import { Navigate, Outlet } from 'react-router'
import { ApiError } from '../api/client'
import { usePlayer } from '../api/player'
import { Loading } from '../components/atoms/Loading'
import { ErrorMessage } from '../components/molecules/ErrorMessage'
import { PageLayout } from '../components/templates/PageLayout'
import { PlayerLayout } from '../components/templates/PlayerLayout'

/** Shows the nested route to logged-in players, and sends the others to the login page. */
export function RequirePlayer() {
  const { data: player, error, isPending, refetch } = usePlayer()

  if (isPending) {
    return (
      <PageLayout>
        <Loading>Loading…</Loading>
      </PageLayout>
    )
  }

  if (error instanceof ApiError && error.status === 401) {
    return <Navigate to="/login" replace />
  }

  if (!player) {
    return (
      <PageLayout>
        <ErrorMessage onRetry={refetch}>Your Steam profile could not be loaded.</ErrorMessage>
      </PageLayout>
    )
  }

  return (
    <PlayerLayout player={player}>
      <Outlet context={player} />
    </PlayerLayout>
  )
}
