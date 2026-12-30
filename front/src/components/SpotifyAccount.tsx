import { useSearchParams } from 'react-router'
import { useUnlinkSpotify } from '../api/player'

export function SpotifyAccount({ linked }: { linked: boolean }) {
  const [searchParams] = useSearchParams()
  const unlink = useUnlinkSpotify()

  if (linked) {
    return (
      <p className="spotify">
        Spotify is linked.
        <button type="button" className="quiet" disabled={unlink.isPending} onClick={() => unlink.mutate()}>
          Unlink
        </button>
        {unlink.isError && <span role="alert">Unlinking failed, please try again.</span>}
      </p>
    )
  }

  return (
    <section className="spotify">
      <p>Link Spotify to compare your games with the music you save and listen to.</p>
      {searchParams.get('spotify') === 'error' && <p role="alert">Spotify could not be linked. Please try again.</p>}
      <LinkButton />
    </section>
  )
}

function LinkButton() {
  // Spotify refuses localhost as a redirect URI, and the session cookie does not follow to another host
  if (window.location.hostname === 'localhost') {
    const url = new URL('/', window.location.href)
    url.hostname = '127.0.0.1'

    return (
      <p>
        Spotify does not accept localhost: <a href={url.href}>continue on {url.origin}</a> and log in there.
      </p>
    )
  }

  // Plain link: Symfony redirects to Spotify
  return (
    <a className="button" href="/spotify/login">
      Link Spotify
    </a>
  )
}
