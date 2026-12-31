import type { ReactNode } from 'react'
import type { Player } from '../../api/player'
import { SpotifyAccount } from '../organisms/SpotifyAccount'
import { TopBar } from '../organisms/TopBar'
import { PageLayout } from './PageLayout'

type Props = {
  player: Player
  children: ReactNode
}

/** The frame of every page for logged-in players. */
export function PlayerLayout({ player, children }: Props) {
  return (
    <PageLayout>
      <TopBar player={player} />
      {!player.spotifyLinked && <SpotifyAccount linked={false} />}
      {children}
      {player.spotifyLinked && <SpotifyAccount linked />}
    </PageLayout>
  )
}
