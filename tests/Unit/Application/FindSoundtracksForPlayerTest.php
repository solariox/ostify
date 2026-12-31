<?php

namespace App\Tests\Unit\Application;

use App\Application\Soundtrack\AlbumMatch;
use App\Application\Soundtrack\FindSoundtracksForPlayer;
use App\Application\Soundtrack\GameSoundtracks;
use App\Application\Soundtrack\SoundtrackPage;
use App\Domain\Soundtrack\Album;
use App\Domain\Soundtrack\Game;
use App\Domain\Soundtrack\ListeningProfile;
use App\Domain\Soundtrack\SoundtrackMatcher;
use App\Domain\Soundtrack\SoundtrackStatus;
use App\Tests\Support\InMemoryMusic;
use PHPUnit\Framework\TestCase;

final class FindSoundtracksForPlayerTest extends TestCase
{
    public function testItCrossesTheGamesWithTheMusicOfThePlayer(): void
    {
        $hades = new Game('1', 'Hades', 500);
        $celeste = new Game('2', 'Celeste', 100);
        $portal = new Game('3', 'Portal', 50);
        $rust = new Game('4', 'Rust', 10);
        $hadesOst = self::album('hades', 'Hades OST');
        $celesteOst = self::album('celeste', 'Celeste OST');
        $portalOst = self::album('portal', 'Portal OST');
        $music = new InMemoryMusic(
            [$rust, $portal, $celeste, $hades],
            [$hadesOst, $celesteOst, $portalOst],
            new ListeningProfile(saved: [$hadesOst], listened: [$hadesOst, $celesteOst]),
        );

        self::assertEquals(new SoundtrackPage([
            // Listened to but not saved: comes first, even if another game was played more
            new GameSoundtracks($celeste, SoundtrackStatus::Listened, [new AlbumMatch($celesteOst, listened: true)]),
            new GameSoundtracks($hades, SoundtrackStatus::InLibrary, [new AlbumMatch($hadesOst, saved: true, listened: true)]),
            new GameSoundtracks($portal, SoundtrackStatus::Missing, [new AlbumMatch($portalOst)]),
            new GameSoundtracks($rust, SoundtrackStatus::NotFound, []),
        ], 4, null), self::find($music));
        self::assertNotContains('Hades soundtrack', $music->searches);
    }

    public function testItWorksWithoutALinkedMusicAccount(): void
    {
        $page = self::find(new InMemoryMusic([new Game('1', 'Celeste', 10)], [self::album('celeste', 'Celeste OST')]));

        self::assertSame(SoundtrackStatus::Missing, $page->items[0]->status);
    }

    public function testItIgnoresTheGamesNeverPlayedUnlessThePlayerListensToThem(): void
    {
        $page = self::find(new InMemoryMusic(
            [new Game('1', 'Hades', 10), new Game('2', 'Rust'), new Game('3', 'Celeste')],
            profile: new ListeningProfile(listened: [self::album('celeste', 'Celeste OST')]),
        ));

        self::assertSame(['Celeste', 'Hades'], self::names($page));
    }

    public function testItKeepsEveryGameWhenThePlaytimeIsHidden(): void
    {
        self::assertSame(['Hades', 'Rust'], self::names(self::find(
            new InMemoryMusic([new Game('1', 'Hades'), new Game('2', 'Rust')]),
        )));
    }

    public function testItOnlySearchesForTheGamesOfThePage(): void
    {
        $music = new InMemoryMusic([new Game('1', 'A', 3), new Game('2', 'B', 2), new Game('3', 'C', 1)]);

        $first = self::find($music, page: 1, perPage: 2);
        self::assertSame([['A', 'B'], 3, 2], [self::names($first), $first->total, $first->nextPage]);
        self::assertSame(['A soundtrack', 'B soundtrack'], $music->searches);

        $last = self::find($music, page: 2, perPage: 2);
        self::assertSame([['C'], 3, null], [self::names($last), $last->total, $last->nextPage]);
    }

    private static function find(InMemoryMusic $music, int $page = 1, int $perPage = 10): SoundtrackPage
    {
        return (new FindSoundtracksForPlayer($music, $music, $music, new SoundtrackMatcher()))('player', $page, $perPage);
    }

    private static function album(string $id, string $name): Album
    {
        return new Album('spotify:album:'.$id, $name, 'https://example.com/'.$id);
    }

    /**
     * @return list<string>
     */
    private static function names(SoundtrackPage $page): array
    {
        return array_map(static fn (GameSoundtracks $item): string => $item->game->name, $page->items);
    }
}
