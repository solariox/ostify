<?php

namespace App\Application\Soundtrack;

use App\Domain\Soundtrack\Album;

final readonly class AlbumMatch
{
    public function __construct(
        public Album $album,
        public bool $saved = false,
        public bool $listened = false,
    ) {
    }
}
