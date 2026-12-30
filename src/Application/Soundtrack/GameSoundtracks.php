<?php

namespace App\Application\Soundtrack;

use App\Domain\Soundtrack\Game;
use App\Domain\Soundtrack\SoundtrackStatus;

final readonly class GameSoundtracks
{
    /**
     * @param list<AlbumMatch> $albums the saved ones first, then the ones the player listens to
     */
    public function __construct(
        public Game $game,
        public SoundtrackStatus $status,
        public array $albums,
    ) {
    }
}
