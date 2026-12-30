<?php

namespace App\Application\Soundtrack;

use App\Domain\Soundtrack\Album;

final readonly class Discovery
{
    public function __construct(
        public string $gameName,
        public Album $album,
    ) {
    }
}
