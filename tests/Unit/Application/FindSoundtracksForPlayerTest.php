<?php

namespace App\Tests\Unit\Application;

use App\Application\Soundtrack\AlbumCatalog;
use App\Application\Soundtrack\FindSoundtracksForPlayer;
use App\Application\Soundtrack\GameLibrary;
use App\Application\Soundtrack\GameSoundtracks;
use App\Domain\Soundtrack\Album;
use App\Domain\Soundtrack\Game;
use App\Domain\Soundtrack\SoundtrackMatcher;
use PHPUnit\Framework\TestCase;

final class FindSoundtracksForPlayerTest extends TestCase
{
    public function testItGivesTheSoundtracksOfEachGame(): void
    {
        $celeste = new Game('Celeste');
        $rust = new Game('Rust');
        $soundtrack = new Album('Celeste (Original Soundtrack)', 'https://example.com/1', 'spotify:album:1');
        $other = new Album('Celeste', 'https://example.com/2', 'spotify:album:2');

        $find = $this->useCase([$celeste, $rust], ['Celeste soundtrack' => [$other, $soundtrack]]);

        self::assertEquals(
            [new GameSoundtracks($celeste, [$soundtrack]), new GameSoundtracks($rust, [])],
            $find('player'),
        );
    }

    public function testItLimitsTheNumberOfGames(): void
    {
        $find = $this->useCase([new Game('A'), new Game('B'), new Game('C')], []);

        self::assertCount(2, $find('player', maxGames: 2));
    }

    public function testAnEmptyLibraryGivesNothing(): void
    {
        self::assertSame([], $this->useCase([], [])('player'));
    }

    /**
     * @param list<Game>                 $games
     * @param array<string, list<Album>> $albumsByQuery
     */
    private function useCase(array $games, array $albumsByQuery): FindSoundtracksForPlayer
    {
        $library = new class($games) implements GameLibrary {
            public function __construct(private array $games)
            {
            }

            public function gamesOf(string $steamId): array
            {
                return $this->games;
            }
        };
        $catalog = new class($albumsByQuery) implements AlbumCatalog {
            public function __construct(private array $albumsByQuery)
            {
            }

            public function search(string $query): array
            {
                return $this->albumsByQuery[$query] ?? [];
            }
        };

        return new FindSoundtracksForPlayer($library, $catalog, new SoundtrackMatcher());
    }
}
