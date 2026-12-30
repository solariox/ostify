<?php

namespace App\Domain\Soundtrack;

/**
 * Decides whether an album is the soundtrack of a game.
 *
 * The title must hold the full name of the game and say that it is a soundtrack.
 */
final class SoundtrackMatcher
{
    private const SOUNDTRACK_WORDS = '/\b(ost|soundtracks?|score|bande originale)\b/u';
    private const SEQUEL_NUMBER = '(?:\d+|ii|iii|iv|v|vi|vii|viii|ix|x)';

    /**
     * @param iterable<Album> $albums
     *
     * @return list<Album>
     */
    public function match(Game $game, iterable $albums): array
    {
        $matching = [];
        foreach ($albums as $album) {
            if ($this->isSoundtrackOf($game, $album)) {
                $matching[] = $album;
            }
        }

        return $matching;
    }

    private function isSoundtrackOf(Game $game, Album $album): bool
    {
        $gameName = $this->normalize($game->name);
        $title = $this->normalize($album->name);

        if ('' === $gameName) {
            return false;
        }

        // "Portal" must not match "Portal 2 Soundtrack"
        $name = sprintf('/(?<!\S)%s(?!\S)(?! %s(?!\S))/u', preg_quote($gameName, '/'), self::SEQUEL_NUMBER);
        $rest = preg_replace($name, '', $title, 1, $found);

        // The soundtrack word is looked for outside the name: a game may be called "Score"
        return 1 === $found && 1 === preg_match(self::SOUNDTRACK_WORDS, $rest);
    }

    private function normalize(string $text): string
    {
        $text = str_replace(['™', '®', '©', "'", '’'], '', mb_strtolower($text));

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text));
    }
}
