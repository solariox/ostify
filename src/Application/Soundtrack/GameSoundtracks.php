<?php

namespace App\Application\Soundtrack;

use App\Domain\Soundtrack\Album;
use App\Domain\Soundtrack\Game;

final readonly class GameSoundtracks
{
    /**
     * @param list<Album> $albums
     */
    public function __construct(
        public Game $game,
        public array $albums,
    ) {
    }
}
