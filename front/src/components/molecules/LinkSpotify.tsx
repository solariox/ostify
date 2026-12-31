import { ButtonLink } from '../atoms/Button'

export function LinkSpotify() {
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

  return <ButtonLink href="/spotify/login">Link Spotify</ButtonLink>
}
