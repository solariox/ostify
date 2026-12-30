<?php

namespace App\Domain\Soundtrack;

final readonly class Game
{
    public function __construct(
        public string $id,
        public string $name,
        public int $playtimeMinutes = 0,
        public ?string $imageUrl = null,
    ) {
    }
}
