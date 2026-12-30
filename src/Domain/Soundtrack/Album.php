<?php

namespace App\Domain\Soundtrack;

final readonly class Album
{
    public function __construct(
        public string $name,
        public string $url,
        public string $uri,
    ) {
    }
}
