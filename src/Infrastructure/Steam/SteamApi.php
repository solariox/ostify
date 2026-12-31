<?php

namespace App\Infrastructure\Steam;

use App\Application\Soundtrack\ExternalServiceUnavailable;
use App\Application\Soundtrack\GameLibrary;
use App\Application\Soundtrack\PlayerDirectory;
use App\Domain\Soundtrack\Game;
use App\Domain\Soundtrack\Player;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class SteamApi implements GameLibrary, PlayerDirectory
{
    private const URL = 'https://api.steampowered.com';

    public function __construct(
        private HttpClientInterface $client,
        #[Autowire(env: 'STEAM_API_KEY')]
        private string $apiKey,
    ) {
    }

    public function gamesOf(string $steamId): array
    {
        // include_appinfo returns the names, which saves one store request per game
        $response = $this->get('/IPlayerService/GetOwnedGames/v0001/', ['steamid' => $steamId, 'include_appinfo' => 1]);

        $games = [];
        foreach ($response['games'] ?? [] as $game) {
            if (isset($game['appid'], $game['name'])) {
                $games[] = new Game(
                    (string) $game['appid'],
                    $game['name'],
                    $game['playtime_forever'] ?? 0,
                    sprintf('https://cdn.cloudflare.steamstatic.com/steam/apps/%s/header.jpg', $game['appid']),
                );
            }
        }

        return $games;
    }

    public function find(string $steamId): ?Player
    {
        $player = $this->get('/ISteamUser/GetPlayerSummaries/v0002/', ['steamids' => $steamId])['players'][0] ?? null;

        return null === $player ? null : new Player($player['personaname'] ?? $steamId, $player['avatar'] ?? '');
    }

    /**
     * @param array<string, string|int> $query
     *
     * @return array<string, mixed>
     */
    private function get(string $path, array $query): array
    {
        try {
            return $this->client->request('GET', self::URL.$path, [
                'query' => $query + ['key' => $this->apiKey, 'format' => 'json'],
            ])->toArray()['response'] ?? [];
        } catch (ExceptionInterface $e) {
            throw ExternalServiceUnavailable::named('Steam', $e);
        }
    }
}
