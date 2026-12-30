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

    public static function reset(): void
    {
        self::$steamConfirmsLogin = true;
    }

    public function __invoke(string $method, string $url): ResponseInterface
    {
        return match (true) {
            str_starts_with($url, 'https://steamcommunity.com/openid/login') => new MockResponse(
                "ns:http://specs.openid.net/auth/2.0\nis_valid:".(self::$steamConfirmsLogin ? 'true' : 'false')."\n",
            ),
            str_starts_with($url, 'https://accounts.spotify.com/api/token') => new JsonMockResponse([
                'access_token' => 'token',
                'expires_in' => 3600,
            ]),
            str_contains($url, '/GetPlayerSummaries/') => new JsonMockResponse(['response' => ['players' => []]]),
            str_contains($url, '/GetOwnedGames/') => new JsonMockResponse(['response' => []]),
            default => throw new \LogicException(sprintf('Unexpected HTTP call in tests: %s %s', $method, $url)),
        };
    }
}
