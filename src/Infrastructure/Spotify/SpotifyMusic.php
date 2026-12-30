<?php

namespace App\Infrastructure\Spotify;

use App\Application\Soundtrack\ExternalServiceUnavailable;
use App\Application\Soundtrack\ListeningProfiles;
use App\Application\Soundtrack\MusicLibrary;
use App\Domain\Soundtrack\Album;
use App\Domain\Soundtrack\ListeningProfile;
use App\Infrastructure\Spotify\Account\SpotifyAccounts;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * The library and the listening habits of the player's own Spotify account.
 */
final readonly class SpotifyMusic implements ListeningProfiles, MusicLibrary
{
    private const URL = 'https://api.spotify.com/v1/me';
    private const LIFETIME = 600;
    private const PAGE_SIZE = 50;
    private const MAX_SAVED_ALBUMS = 2000;
    private const MAX_URIS_PER_CALL = 40;

    public function __construct(
        private HttpClientInterface $client,
        private CacheInterface $cache,
        private SpotifyAccounts $accounts,
    ) {
    }

    public static function savedCacheKey(string $steamId): string
    {
        return 'spotify.saved.'.$steamId;
    }

    public static function listenedCacheKey(string $steamId): string
    {
        return 'spotify.listened.'.$steamId;
    }

    public function of(string $steamId): ListeningProfile
    {
        $token = $this->accounts->accessToken($steamId);

        try {
            return new ListeningProfile(
                $this->cache->get(self::savedCacheKey($steamId), function (ItemInterface $item) use ($token): array {
                    $item->expiresAfter(self::LIFETIME);

                    return $this->savedAlbums($token);
                }),
                $this->cache->get(self::listenedCacheKey($steamId), function (ItemInterface $item) use ($token): array {
                    $item->expiresAfter(self::LIFETIME);

                    return $this->listenedAlbums($token);
                }),
            );
        } catch (ExceptionInterface $e) {
            throw ExternalServiceUnavailable::named('Spotify', $e);
        }
    }

    public function save(string $steamId, array $albumUris): void
    {
        $token = $this->accounts->accessToken($steamId);

        try {
            foreach (array_chunk($albumUris, self::MAX_URIS_PER_CALL) as $uris) {
                $this->client->request('PUT', self::URL.'/library', [
                    'auth_bearer' => $token,
                    'headers' => ['Content-Length' => '0'],
                    'query' => ['uris' => implode(',', $uris)],
                ])->getContent();
            }
        } catch (ExceptionInterface $e) {
            throw ExternalServiceUnavailable::named('Spotify', $e);
        } finally {
            $this->cache->delete(self::savedCacheKey($steamId));
        }
    }

    /**
     * @return list<Album>
     */
    private function savedAlbums(#[\SensitiveParameter] string $token): array
    {
        $albums = [];
        for ($offset = 0; $offset < self::MAX_SAVED_ALBUMS; $offset += self::PAGE_SIZE) {
            $page = $this->client->request('GET', self::URL.'/albums', [
                'auth_bearer' => $token,
                'query' => ['limit' => self::PAGE_SIZE, 'offset' => $offset],
            ])->toArray();
            array_push($albums, ...array_column($page['items'], 'album'));

            if (null === ($page['next'] ?? null)) {
                break;
            }
        }

        return SpotifyAlbums::fromApi($albums);
    }

    /**
     * @return list<Album> the albums of the last played tracks, and of the favorite ones of the last weeks, months and year
     */
    private function listenedAlbums(#[\SensitiveParameter] string $token): array
    {
        $get = fn (string $path, array $query) => $this->client->request('GET', self::URL.$path, [
            'auth_bearer' => $token,
            'query' => $query + ['limit' => self::PAGE_SIZE],
        ]);

        // The client only waits when a response is read, so these four calls run at the same time
        $recent = $get('/player/recently-played', []);
        $tops = array_map(
            static fn (string $range) => $get('/top/tracks', ['time_range' => $range]),
            ['short_term', 'medium_term', 'long_term'],
        );

        $tracks = array_column($recent->toArray()['items'], 'track');
        foreach ($tops as $top) {
            array_push($tracks, ...$top->toArray()['items']);
        }

        return SpotifyAlbums::fromApi(array_column($tracks, 'album'));
    }
}
