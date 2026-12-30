<?php

namespace App\Tests\Unit\Domain;

use App\Domain\Soundtrack\Album;
use App\Domain\Soundtrack\Game;
use App\Domain\Soundtrack\SoundtrackMatcher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SoundtrackMatcherTest extends TestCase
{
    #[DataProvider('titles')]
    public function testItRecognizesTheSoundtrackOfAGame(string $game, string $title, bool $expected): void
    {
        $album = new Album($title, 'https://example.com', 'spotify:album:1');

        self::assertSame($expected ? [$album] : [], (new SoundtrackMatcher())->match(new Game($game), [$album]));
    }

    public static function titles(): iterable
    {
        yield 'usual title' => ['Hollow Knight', 'Hollow Knight (Original Soundtrack)', true];
        yield 'short form' => ['Celeste', 'Celeste OST', true];
        yield 'case, punctuation and trademark' => ['DOOM™ Eternal', 'Doom: Eternal - Original Game Soundtrack', true];
        yield 'apostrophes' => ["Baldur's Gate 3", 'Baldur’s Gate 3 (Original Soundtrack)', true];
        yield 'accents' => ['Pokémon', 'POKÉMON Soundtrack', true];
        yield 'sequel of a numbered game' => ['Portal 2', 'Portal 2 Soundtrack', true];
        yield 'soundtrack of the sequel' => ['Portal', 'Portal 2 Soundtrack', false];
        yield 'sequel in roman numerals' => ['Hades', 'Hades II (Original Soundtrack)', false];
        yield 'volume number after the keyword' => ['Hades', 'Hades: Original Soundtrack 2', true];
        yield 'name inside another word' => ['Rust', 'Trusted Soundtrack', false];
        yield 'same name, not a soundtrack' => ['Rust', 'Rust', false];
        yield 'keyword inside another word' => ['Rust', 'Rust Lost', false];
        yield 'soundtrack of another game' => ['Celeste', 'Hollow Knight (Original Soundtrack)', false];
        yield 'game named like the keyword' => ['Score', 'Score', false];
        yield 'nameless game' => ['™', 'Original Soundtrack', false];
    }
}
