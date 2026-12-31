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
    private const SCREEN_WORDS = '/\b(motion picture|film|movie|television|tv|series|season|musical|broadway|netflix)\b/u';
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

    /**
     * @param iterable<Album> $albums
     *
     * @return list<Album> the albums that look like the soundtrack of a game, whichever it is
     */
    public function soundtracksAmong(iterable $albums): array
    {
        $soundtracks = [];
        foreach ($albums as $album) {
            $title = $this->normalize($album->name);
            if (preg_match(self::SOUNDTRACK_WORDS, $title) && !preg_match(self::SCREEN_WORDS, $title)) {
                $soundtracks[] = $album;
            }
        }

        return $soundtracks;
    }

    /**
     * "Hades (Original Soundtrack)" gives "Hades".
     */
    public function guessGameName(Album $album): string
    {
        $word = '(?:ost|soundtracks?|score|bande originale)';
        $name = preg_replace('/\s*[(\[][^)\]]*\b'.$word.'\b[^)\]]*[)\]].*$/iu', '', $album->name) ?? '';
        $name = preg_replace('/[\s:|,–—-]*\b(?:(?:the|official|original|complete|video|game)\s+)*'.$word.'\b.*$/iu', '', $name) ?? '';

        return '' === trim($name) ? $album->name : trim($name);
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
        $rest = preg_replace($name, '', $title, 1, $found) ?? '';

        // The soundtrack word is looked for outside the name: a game may be called "Score"
        return 1 === $found && 1 === preg_match(self::SOUNDTRACK_WORDS, $rest);
    }

    private function normalize(string $text): string
    {
        $text = str_replace(['™', '®', '©', "'", '’'], '', mb_strtolower($text));

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? '');
    }
}
