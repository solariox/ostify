import { useOutletContext } from 'react-router'
import type { Player } from '../api/player'

/** The logged-in player, in the pages nested in RequirePlayer. */
export function usePlayerContext() {
  return useOutletContext<Player>()
}
