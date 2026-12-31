import { useSearchParams } from 'react-router'
import { Alert } from '../components/atoms/Alert'
import { ButtonLink } from '../components/atoms/Button'
import { LoginLayout } from '../components/templates/LoginLayout'

export function LoginPage() {
  const [searchParams] = useSearchParams()

  return (
    <LoginLayout>
      <h1>The music of the games you play</h1>
      <p>Ostify finds the soundtracks of your Steam games and adds the missing ones to Spotify.</p>
      {searchParams.get('error') === 'steam' && <Alert>Steam did not confirm your login. Please try again.</Alert>}
      <ButtonLink href="/steam/login">Sign in through Steam</ButtonLink>
    </LoginLayout>
  )
}
