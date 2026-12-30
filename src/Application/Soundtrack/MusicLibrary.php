<?php

namespace App\Application\Soundtrack;

interface MusicLibrary
{
    /**
     * @param list<string> $albumUris
     *
     * @throws MusicAccountNotLinked
     * @throws ExternalServiceUnavailable
     */
    public function save(string $steamId, array $albumUris): void;
}
