import { useSearchParams } from 'react-router'

export function LoginPage() {
  const [searchParams] = useSearchParams()

  return (
    <main>
      <h1>Ostify</h1>
      <p>Find the soundtracks of your Steam games on Spotify.</p>
      {searchParams.get('error') === 'steam' && (
        <p role="alert" className="error">
          Steam did not confirm your login. Please try again.
        </p>
      )}
      {/* Plain link: Symfony redirects to Steam */}
      <a className="button" href="/steam/login">
        Sign in through Steam
      </a>
    </main>
  )
}
