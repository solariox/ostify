<?php

namespace App\Infrastructure\Spotify\Account;

use App\Application\Soundtrack\ExternalServiceUnavailable;
use App\Application\Soundtrack\MusicAccountNotLinked;
use App\Infrastructure\Spotify\SpotifyMusic;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Links the Spotify accounts of the players, with the OAuth authorization code flow.
 */
final readonly class SpotifyAccounts
{
    private const URL = 'https://accounts.spotify.com';
    private const SCOPES = 'user-library-read user-library-modify user-top-read user-read-recently-played';

    public function __construct(
        private HttpClientInterface $client,
        private EntityManagerInterface $entityManager,
        private CacheInterface $cache,
        private TokenCipher $cipher,
        #[Autowire(env: 'SPOTIFY_CLIENT_ID')]
        private string $clientId,
        #[Autowire(env: 'SPOTIFY_CLIENT_SECRET')]
        private string $clientSecret,
    ) {
    }

    public function authorizationUrl(string $state, string $redirectUri): string
    {
        return self::URL.'/authorize?'.http_build_query([
            'response_type' => 'code',
            'client_id' => $this->clientId,
            'scope' => self::SCOPES,
            'redirect_uri' => $redirectUri,
            'state' => $state,
        ]);
    }

    /**
     * @throws ExternalServiceUnavailable
     */
    public function link(string $steamId, #[\SensitiveParameter] string $code, string $redirectUri): void
    {
        try {
            $token = $this->requestToken(['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => $redirectUri]);
        } catch (ExceptionInterface $e) {
            throw ExternalServiceUnavailable::named('Spotify', $e);
        }

        $this->store($steamId, $token['refresh_token']);
        $this->forgetCache($steamId);
    }

    public function unlink(string $steamId): void
    {
        if ($account = $this->entityManager->find(SpotifyAccount::class, $steamId)) {
            $this->entityManager->remove($account);
            $this->entityManager->flush();
        }
        $this->forgetCache($steamId);
    }

    public function isLinked(string $steamId): bool
    {
        return null !== $this->entityManager->find(SpotifyAccount::class, $steamId);
    }

    /**
     * @throws MusicAccountNotLinked
     * @throws ExternalServiceUnavailable
     */
    public function accessToken(string $steamId): string
    {
        $account = $this->entityManager->find(SpotifyAccount::class, $steamId) ?? throw new MusicAccountNotLinked();

        try {
            return $this->cache->get($this->cacheKey($steamId), function (ItemInterface $item) use ($account): string {
                $refreshToken = $this->cipher->decrypt($account->encryptedRefreshToken);
                if (null === $refreshToken) {
                    $this->unlink($account->steamId);

                    throw new MusicAccountNotLinked();
                }

                $token = $this->requestToken(['grant_type' => 'refresh_token', 'refresh_token' => $refreshToken]);
                // Spotify sometimes replaces the refresh token, and the former one then stops working
                if (isset($token['refresh_token'])) {
                    $this->store($account->steamId, $token['refresh_token']);
                }
                $item->expiresAfter(max(1, $token['expires_in'] - 60));

                return $token['access_token'];
            });
        } catch (ClientExceptionInterface $e) {
            // The player removed the app from their Spotify account, or the token expired
            if ('invalid_grant' === ($e->getResponse()->toArray(false)['error'] ?? null)) {
                $this->unlink($steamId);

                throw new MusicAccountNotLinked();
            }

            throw ExternalServiceUnavailable::named('Spotify', $e);
        } catch (ExceptionInterface $e) {
            throw ExternalServiceUnavailable::named('Spotify', $e);
        }
    }

    /**
     * @param array<string, string> $body
     *
     * @return array<string, mixed>
     */
    private function requestToken(#[\SensitiveParameter] array $body): array
    {
        return $this->client->request('POST', self::URL.'/api/token', [
            'auth_basic' => [$this->clientId, $this->clientSecret],
            'body' => $body,
        ])->toArray();
    }

    private function store(string $steamId, #[\SensitiveParameter] string $refreshToken): void
    {
        $encrypted = $this->cipher->encrypt($refreshToken);
        if ($account = $this->entityManager->find(SpotifyAccount::class, $steamId)) {
            $account->encryptedRefreshToken = $encrypted;
        } else {
            $this->entityManager->persist(new SpotifyAccount($steamId, $encrypted));
        }
        $this->entityManager->flush();
    }

    private function forgetCache(string $steamId): void
    {
        $this->cache->delete($this->cacheKey($steamId));
        $this->cache->delete(SpotifyMusic::savedCacheKey($steamId));
        $this->cache->delete(SpotifyMusic::listenedCacheKey($steamId));
    }

    private function cacheKey(string $steamId): string
    {
        return 'spotify.user_token.'.$steamId;
    }
}
