<?php

namespace App\Domain\Soundtrack;

/**
 * What a player keeps in their music library, and what they listen to.
 */
final readonly class ListeningProfile
{
    /**
     * @param list<Album> $saved
     * @param list<Album> $listened
     */
    public function __construct(
        public array $saved = [],
        public array $listened = [],
    ) {
    }
}
