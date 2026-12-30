<?php

namespace App\Application\Soundtrack;

use App\Domain\Soundtrack\Album;
use App\Domain\Soundtrack\SoundtrackMatcher;

/**
 * Finds the games whose music the player likes, but which they do not own.
 */
final readonly class DiscoverGames
{
    public function __construct(
        private GameLibrary $gameLibrary,
        private ListeningProfiles $listeningProfiles,
        private SoundtrackMatcher $matcher,
    ) {
    }

    /**
     * @return list<Discovery>
     *
     * @throws MusicAccountNotLinked
     * @throws ExternalServiceUnavailable
     */
    public function __invoke(string $steamId): array
    {
        $profile = $this->listeningProfiles->of($steamId);
        $soundtracks = array_column(
            $this->matcher->soundtracksAmong([...$profile->listened, ...$profile->saved]),
            null,
            'uri',
        );

        foreach ($this->gameLibrary->gamesOf($steamId) as $game) {
            foreach ($this->matcher->match($game, $soundtracks) as $owned) {
                unset($soundtracks[$owned->uri]);
            }
        }

        return array_map(
            fn (Album $album): Discovery => new Discovery($this->matcher->guessGameName($album), $album),
            array_values($soundtracks),
        );
    }
}
