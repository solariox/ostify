<?php

namespace App\Tests\Unit\Domain;

use App\Domain\Soundtrack\Album;
use App\Domain\Soundtrack\Game;
use App\Domain\Soundtrack\SoundtrackMatcher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class SoundtrackMatcherTest extends TestCase
{
    #[DataProvider('titles')]
    public function testItRecognizesTheSoundtrackOfAGame(string $game, string $title, bool $expected): void
    {
        $album = self::album($title);

        self::assertSame($expected ? [$album] : [], (new SoundtrackMatcher())->match(new Game('1', $game), [$album]));
    }

    /**
     * @return iterable<string, array{string, string, bool}>
     */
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

    #[TestWith(['Celeste (Original Soundtrack)', true])]
    #[TestWith(['Random Access Memories', false])]
    #[TestWith(['Interstellar (Original Motion Picture Soundtrack)', false])]
    #[TestWith(['Stranger Things, Season 4 (Original Score from the Netflix Series)', false])]
    public function testItTellsGameSoundtracksFromTheRest(string $title, bool $expected): void
    {
        $album = self::album($title);

        self::assertSame($expected ? [$album] : [], (new SoundtrackMatcher())->soundtracksAmong([$album]));
    }

    #[TestWith(['Hades (Original Soundtrack)', 'Hades'])]
    #[TestWith(['Hades: Original Soundtrack', 'Hades'])]
    #[TestWith(['NieR:Automata - The Official Video Game Soundtrack', 'NieR:Automata'])]
    #[TestWith(['Celeste OST', 'Celeste'])]
    #[TestWith(['Pokémon Original Soundtrack, Vol. 2', 'Pokémon'])]
    #[TestWith(['Original Soundtrack', 'Original Soundtrack'])]
    public function testItGuessesTheNameOfTheGame(string $title, string $expected): void
    {
        self::assertSame($expected, (new SoundtrackMatcher())->guessGameName(self::album($title)));
    }

    private static function album(string $title): Album
    {
        return new Album('spotify:album:1', $title, 'https://example.com');
    }
}
