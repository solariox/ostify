import { useSearchParams } from 'react-router'
import { useUnlinkSpotify } from '../../api/player'
import { Alert } from '../atoms/Alert'
import { Button } from '../atoms/Button'
import { LinkSpotify } from '../molecules/LinkSpotify'
import styles from './SpotifyAccount.module.css'

export function SpotifyAccount({ linked }: { linked: boolean }) {
  const [searchParams] = useSearchParams()
  const unlink = useUnlinkSpotify()

  if (linked) {
    return (
      <section className={styles.linked}>
        Spotify is linked.
        <Button variant="quiet" disabled={unlink.isPending} onClick={() => unlink.mutate()}>
          Unlink
        </Button>
        {unlink.isError && <Alert>Unlinking failed, please try again.</Alert>}
      </section>
    )
  }

  return (
    <section className={styles.unlinked}>
      <p>Link Spotify to compare your games with the music you save and listen to.</p>
      {searchParams.get('spotify') === 'error' && <Alert>Spotify could not be linked. Please try again.</Alert>}
      <LinkSpotify />
    </section>
  )
}
