<?php

namespace App\Domain\Soundtrack;

final readonly class Player
{
    public function __construct(
        public string $name,
        public string $avatarUrl,
    ) {
    }
}
