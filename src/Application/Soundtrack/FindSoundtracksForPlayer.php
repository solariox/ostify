<?php

namespace App\Application\Soundtrack;

use App\Domain\Soundtrack\SoundtrackMatcher;

final readonly class FindSoundtracksForPlayer
{
    public function __construct(
        private GameLibrary $gameLibrary,
        private AlbumCatalog $albumCatalog,
        private SoundtrackMatcher $matcher,
    ) {
    }

    /**
     * @return list<GameSoundtracks>
     *
     * @throws ExternalServiceUnavailable
     */
    public function __invoke(string $steamId, int $maxGames = 5): array
    {
        $results = [];
        foreach (array_slice($this->gameLibrary->gamesOf($steamId), 0, $maxGames) as $game) {
            $albums = $this->albumCatalog->search($game->name.' soundtrack');
            $results[] = new GameSoundtracks($game, $this->matcher->match($game, $albums));
        }

        return $results;
    }
}
