<?php

namespace App\Application\Soundtrack;

use App\Domain\Soundtrack\Album;
use App\Domain\Soundtrack\Game;
use App\Domain\Soundtrack\ListeningProfile;
use App\Domain\Soundtrack\SoundtrackMatcher;
use App\Domain\Soundtrack\SoundtrackStatus;

/**
 * Crosses the games of a player with the music they save and listen to.
 *
 * Works without a linked music account too: the soundtracks are then all considered missing.
 */
final readonly class FindSoundtracksForPlayer
{
    public function __construct(
        private GameLibrary $gameLibrary,
        private AlbumCatalog $albumCatalog,
        private ListeningProfiles $listeningProfiles,
        private SoundtrackMatcher $matcher,
    ) {
    }

    /**
     * @throws ExternalServiceUnavailable
     */
    public function __invoke(string $steamId, int $page = 1, int $perPage = 10): SoundtrackPage
    {
        $profile = $this->soundtracksOf($steamId);
        $games = $this->sort($this->relevantGames($this->gameLibrary->gamesOf($steamId), $profile), $profile);

        return new SoundtrackPage(
            array_map(
                fn (Game $game): GameSoundtracks => $this->findSoundtracks($game, $profile),
                array_slice($games, ($page - 1) * $perPage, $perPage),
            ),
            count($games),
            $page * $perPage < count($games) ? $page + 1 : null,
        );
    }

    private function soundtracksOf(string $steamId): ListeningProfile
    {
        try {
            $profile = $this->listeningProfiles->of($steamId);
        } catch (MusicAccountNotLinked) {
            return new ListeningProfile();
        }

        return new ListeningProfile(
            $this->matcher->soundtracksAmong($profile->saved),
            $this->matcher->soundtracksAmong($profile->listened),
        );
    }

    /**
     * @param list<Game> $games
     *
     * @return list<Game> the games the player launched, or whose music they listen to
     */
    private function relevantGames(array $games, ListeningProfile $profile): array
    {
        // Steam lets players hide their playtime: every game then looks like it was never launched
        if (!array_any($games, static fn (Game $game): bool => $game->playtimeMinutes > 0)) {
            return $games;
        }

        return array_values(array_filter(
            $games,
            fn (Game $game): bool => $game->playtimeMinutes > 0 || [] !== $this->matcher->match($game, $profile->listened),
        ));
    }

    /**
     * @param list<Game> $games
     *
     * @return list<Game> first the soundtracks the player listens to without saving them, then the most played games
     */
    private function sort(array $games, ListeningProfile $profile): array
    {
        $toSave = [];
        foreach ($games as $game) {
            $toSave[$game->id] = [] !== $this->matcher->match($game, $profile->listened)
                && [] === $this->matcher->match($game, $profile->saved);
        }
        usort($games, static fn (Game $a, Game $b): int => [$toSave[$b->id], $b->playtimeMinutes] <=> [$toSave[$a->id], $a->playtimeMinutes]);

        return $games;
    }

    private function findSoundtracks(Game $game, ListeningProfile $profile): GameSoundtracks
    {
        $saved = $this->byUri($this->matcher->match($game, $profile->saved));
        $listened = $this->byUri($this->matcher->match($game, $profile->listened));
        // No need to search for a soundtrack the player already has
        $found = [] !== $saved ? [] : $this->byUri(
            $this->matcher->match($game, $this->albumCatalog->search($game->name.' soundtrack')),
        );

        $albums = $saved + $listened + $found;

        return new GameSoundtracks(
            $game,
            match (true) {
                [] !== $saved => SoundtrackStatus::InLibrary,
                [] !== $listened => SoundtrackStatus::Listened,
                [] !== $found => SoundtrackStatus::Missing,
                default => SoundtrackStatus::NotFound,
            },
            array_map(
                static fn (Album $album): AlbumMatch => new AlbumMatch($album, isset($saved[$album->uri]), isset($listened[$album->uri])),
                array_values($albums),
            ),
        );
    }

    /**
     * @param list<Album> $albums
     *
     * @return array<string, Album>
     */
    private function byUri(array $albums): array
    {
        return array_column($albums, null, 'uri');
    }
}
