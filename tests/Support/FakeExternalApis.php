<?php

namespace App\Tests\Support;

use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Answers every outgoing HTTP call in the test environment, so that no test reaches Steam or Spotify.
 */
final class FakeExternalApis
{
    public const CELESTE = 'spotify:album:celeste000000000000000';
    public const HADES = 'spotify:album:hades00000000000000000';

    public static bool $steamConfirmsLogin = true;
    public static bool $spotifyWorks = true;
    public static bool $spotifyAccessRevoked = false;
    /** @var list<string> */
    public static array $savedUris = [];

    public static function reset(): void
    {
        self::$steamConfirmsLogin = true;
        self::$spotifyWorks = true;
        self::$spotifyAccessRevoked = false;
        self::$savedUris = [];
    }

    /**
     * @param array<string, mixed> $options
     */
    public function __invoke(string $method, string $url, array $options): ResponseInterface
    {
        $path = strtok($url, '?');
        parse_str((string) parse_url($url, \PHP_URL_QUERY), $query);
        $body = $options['body'] ?? '';
        parse_str(is_string($body) ? $body : '', $form);

        if (!self::$spotifyWorks && str_contains($url, 'spotify.com')) {
            return new MockResponse('', ['http_code' => 500]);
        }

        return match ($method.' '.$path) {
            'POST https://steamcommunity.com/openid/login' => new MockResponse(
                "ns:http://specs.openid.net/auth/2.0\nis_valid:".(self::$steamConfirmsLogin ? 'true' : 'false')."\n",
            ),
            'GET https://api.steampowered.com/ISteamUser/GetPlayerSummaries/v0002/' => new JsonMockResponse(['response' => ['players' => [
                ['personaname' => 'Gordon', 'avatar' => 'https://example.com/avatar.jpg'],
            ]]]),
            'GET https://api.steampowered.com/IPlayerService/GetOwnedGames/v0001/' => new JsonMockResponse(['response' => ['games' => [
                ['appid' => 504230, 'name' => 'Celeste', 'playtime_forever' => 90],
            ]]]),
            'POST https://accounts.spotify.com/api/token' => self::token($form),
            'GET https://api.spotify.com/v1/search' => self::albums([self::CELESTE => 'Celeste (Original Soundtrack)', 'spotify:album:other' => 'Celeste']),
            'GET https://api.spotify.com/v1/me/albums' => new JsonMockResponse([
                'items' => array_map(static fn (string $uri): array => ['album' => self::album($uri, 'Celeste (Original Soundtrack)')], self::$savedUris),
                'next' => null,
            ]),
            'GET https://api.spotify.com/v1/me/player/recently-played' => new JsonMockResponse(['items' => [
                ['track' => ['album' => self::album(self::CELESTE, 'Celeste (Original Soundtrack)')]],
            ]]),
            'GET https://api.spotify.com/v1/me/top/tracks' => new JsonMockResponse(['items' => [
                ['album' => self::album(self::HADES, 'Hades (Original Soundtrack)')],
            ]]),
            'PUT https://api.spotify.com/v1/me/library' => self::save($query),
            default => throw new \LogicException(sprintf('Unexpected HTTP call in tests: %s %s', $method, $url)),
        };
    }

    /**
     * @param array<mixed> $form
     */
    private static function token(array $form): MockResponse
    {
        if ('refresh_token' === $form['grant_type'] && (self::$spotifyAccessRevoked || 'refresh' !== $form['refresh_token'])) {
            return new JsonMockResponse(['error' => 'invalid_grant'], ['http_code' => 400]);
        }

        return new JsonMockResponse(['access_token' => 'token', 'expires_in' => 3600]
            + ('authorization_code' === $form['grant_type'] ? ['refresh_token' => 'refresh'] : []));
    }

    /**
     * @param array<mixed> $query
     */
    private static function save(array $query): MockResponse
    {
        $uris = $query['uris'] ?? null;
        if (!is_string($uris)) {
            throw new \LogicException('Spotify needs the URIs to save.');
        }
        self::$savedUris = [...self::$savedUris, ...explode(',', $uris)];

        return new MockResponse();
    }

    /**
     * @param array<string, string> $names
     */
    private static function albums(array $names): MockResponse
    {
        return new JsonMockResponse(['albums' => ['items' => array_map(self::album(...), array_keys($names), $names)]]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function album(string $uri, string $name): array
    {
        return [
            'uri' => $uri,
            'name' => $name,
            'external_urls' => ['spotify' => 'https://example.com/album'],
            'images' => [['url' => 'https://example.com/cover.jpg']],
        ];
    }
}
