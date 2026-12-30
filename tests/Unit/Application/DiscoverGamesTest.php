<?php

namespace App\Tests\Unit\Application;

use App\Application\Soundtrack\DiscoverGames;
use App\Application\Soundtrack\Discovery;
use App\Application\Soundtrack\MusicAccountNotLinked;
use App\Domain\Soundtrack\Album;
use App\Domain\Soundtrack\Game;
use App\Domain\Soundtrack\ListeningProfile;
use App\Domain\Soundtrack\SoundtrackMatcher;
use App\Tests\Support\InMemoryMusic;
use PHPUnit\Framework\TestCase;

final class DiscoverGamesTest extends TestCase
{
    public function testItFindsTheGamesThePlayerOnlyKnowsByTheirMusic(): void
    {
        $hades = new Album('1', 'Hades (Original Soundtrack)', '');
        $celeste = new Album('2', 'Celeste OST', '');
        $pop = new Album('3', 'Random Access Memories', '');
        $music = new InMemoryMusic(
            [new Game('1', 'Celeste')],
            profile: new ListeningProfile(saved: [$hades, $celeste], listened: [$hades, $pop]),
        );

        self::assertEquals([new Discovery('Hades', $hades)], (new DiscoverGames($music, $music, new SoundtrackMatcher()))('player'));
    }

    public function testItNeedsAMusicAccount(): void
    {
        $music = new InMemoryMusic();

        $this->expectException(MusicAccountNotLinked::class);
        (new DiscoverGames($music, $music, new SoundtrackMatcher()))('player');
    }
}
