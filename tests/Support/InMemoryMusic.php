<?php

namespace App\Tests\Support;

use App\Application\Soundtrack\AlbumCatalog;
use App\Application\Soundtrack\GameLibrary;
use App\Application\Soundtrack\ListeningProfiles;
use App\Application\Soundtrack\MusicAccountNotLinked;
use App\Domain\Soundtrack\Album;
use App\Domain\Soundtrack\Game;
use App\Domain\Soundtrack\ListeningProfile;

/**
 * Plays the part of Steam and Spotify in the tests of the use cases.
 */
final class InMemoryMusic implements GameLibrary, AlbumCatalog, ListeningProfiles
{
    /** @var list<string> */
    public array $searches = [];

    /**
     * @param list<Game>  $games
     * @param list<Album> $catalog
     */
    public function __construct(
        private array $games = [],
        private array $catalog = [],
        private ?ListeningProfile $profile = null,
    ) {
    }

    public function gamesOf(string $steamId): array
    {
        return $this->games;
    }

    public function search(string $query): array
    {
        $this->searches[] = $query;

        return $this->catalog;
    }

    public function of(string $steamId): ListeningProfile
    {
        return $this->profile ?? throw new MusicAccountNotLinked();
    }
}
