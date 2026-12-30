<?php

namespace App\Tests\Unit\Infrastructure;

use App\Application\Soundtrack\ExternalServiceUnavailable;
use App\Domain\Soundtrack\Game;
use App\Domain\Soundtrack\Player;
use App\Infrastructure\Steam\SteamApi;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class SteamApiTest extends TestCase
{
    public function testItListsTheGamesOfAPlayer(): void
    {
        $api = $this->api(new JsonMockResponse(['response' => ['game_count' => 1, 'games' => [
            ['appid' => 504230, 'name' => 'Celeste', 'playtime_forever' => 12, 'some_future_field' => true],
        ]]]));

        self::assertEquals([new Game('504230', 'Celeste', 12, 'https://cdn.cloudflare.steamstatic.com/steam/apps/504230/header.jpg')], $api->gamesOf('1'));
    }

    public function testAPrivateLibraryIsEmpty(): void
    {
        self::assertSame([], $this->api(new JsonMockResponse(['response' => []]))->gamesOf('1'));
    }

    public function testItFindsAPlayerWhoseProfileIsMostlyHidden(): void
    {
        $api = $this->api(new JsonMockResponse(['response' => ['players' => [
            ['steamid' => '1', 'personaname' => 'Gordon', 'avatar' => 'https://example.com/a.jpg'],
        ]]]));

        self::assertEquals(new Player('Gordon', 'https://example.com/a.jpg'), $api->find('1'));
    }

    public function testAnErrorIsReportedAsAnUnavailableService(): void
    {
        $this->expectException(ExternalServiceUnavailable::class);
        $this->api(new MockResponse('', ['http_code' => 403]))->gamesOf('1');
    }

    private function api(MockResponse $response): SteamApi
    {
        return new SteamApi(new MockHttpClient($response), 'key');
    }
}
