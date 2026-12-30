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
    public static bool $steamConfirmsLogin = true;
    public static bool $spotifyWorks = true;

    public static function reset(): void
    {
        self::$steamConfirmsLogin = true;
        self::$spotifyWorks = true;
    }

    public function __invoke(string $method, string $url): ResponseInterface
    {
        return match (true) {
            str_starts_with($url, 'https://steamcommunity.com/openid/login') => new MockResponse(
                "ns:http://specs.openid.net/auth/2.0\nis_valid:".(self::$steamConfirmsLogin ? 'true' : 'false')."\n",
            ),
            !self::$spotifyWorks && str_contains($url, 'spotify.com') => new MockResponse('', ['http_code' => 400]),
            str_starts_with($url, 'https://accounts.spotify.com/api/token') => new JsonMockResponse([
                'access_token' => 'token',
                'expires_in' => 3600,
            ]),
            str_contains($url, '/GetPlayerSummaries/') => new JsonMockResponse(['response' => ['players' => [
                ['personaname' => 'Gordon', 'avatar' => 'https://example.com/avatar.jpg'],
            ]]]),
            str_contains($url, '/GetOwnedGames/') => new JsonMockResponse(['response' => ['games' => [
                ['appid' => 504230, 'name' => 'Celeste'],
            ]]]),
            str_starts_with($url, 'https://api.spotify.com/v1/search') => new JsonMockResponse(['albums' => ['items' => [
                self::album('Celeste (Original Soundtrack)'),
                self::album('Celeste'),
            ]]]),
            default => throw new \LogicException(sprintf('Unexpected HTTP call in tests: %s %s', $method, $url)),
        };
    }

    private static function album(string $name): array
    {
        return ['name' => $name, 'external_urls' => ['spotify' => 'https://example.com/album'], 'uri' => 'spotify:album:1'];
    }
}
