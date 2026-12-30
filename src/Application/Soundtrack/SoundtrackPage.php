<?php

namespace App\Application\Soundtrack;

final readonly class SoundtrackPage
{
    /**
     * @param list<GameSoundtracks> $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public ?int $nextPage,
    ) {
    }
}
