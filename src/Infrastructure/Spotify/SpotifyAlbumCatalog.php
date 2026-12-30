<?php

namespace App\Infrastructure\Spotify;

use App\Application\Soundtrack\AlbumCatalog;
use App\Application\Soundtrack\ExternalServiceUnavailable;
use App\Domain\Soundtrack\Album;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class SpotifyAlbumCatalog implements AlbumCatalog
{
    private const TOKEN_URL = 'https://accounts.spotify.com/api/token';
    private const SEARCH_URL = 'https://api.spotify.com/v1/search';
    private const SEARCH_LIFETIME = 86400;

    public function __construct(
        private HttpClientInterface $client,
        private CacheInterface $cache,
        #[Autowire(env: 'SPOTIFY_CLIENT_ID')]
        private string $clientId,
        #[Autowire(env: 'SPOTIFY_CLIENT_SECRET')]
        private string $clientSecret,
    ) {
    }

    public function search(string $query): array
    {
        try {
            $items = $this->cache->get('spotify.search.'.hash('xxh128', $query), function (ItemInterface $item) use ($query): array {
                $item->expiresAfter(self::SEARCH_LIFETIME);

                return $this->client->request('GET', self::SEARCH_URL, [
                    'auth_bearer' => $this->accessToken(),
                    'query' => ['q' => $query, 'type' => 'album', 'limit' => 10],
                ])->toArray()['albums']['items'] ?? [];
            });
        } catch (ExceptionInterface $e) {
            throw ExternalServiceUnavailable::named('Spotify', $e);
        }

        return array_map(
            static fn (array $album): Album => new Album($album['name'], $album['external_urls']['spotify'], $album['uri']),
            array_values(array_filter($items)),
        );
    }

    private function accessToken(): string
    {
        return $this->cache->get('spotify.access_token', function (ItemInterface $item): string {
            $token = $this->client->request('POST', self::TOKEN_URL, [
                'body' => [
                    'grant_type' => 'client_credentials',
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                ],
            ])->toArray();

            // Renewed one minute early, so that it never expires during a request
            $item->expiresAfter(max(1, $token['expires_in'] - 60));

            return $token['access_token'];
        });
    }
}
