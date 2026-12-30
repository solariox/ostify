<?php

namespace App\Domain\Soundtrack;

final readonly class Album
{
    public function __construct(
        public string $uri,
        public string $name,
        public string $url,
        public ?string $imageUrl = null,
    ) {
    }
}
