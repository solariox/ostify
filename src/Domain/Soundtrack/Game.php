<?php

namespace App\Domain\Soundtrack;

final readonly class Game
{
    public function __construct(
        public string $name,
    ) {
    }
}
