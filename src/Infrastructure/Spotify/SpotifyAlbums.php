<?php

namespace App\Infrastructure\Spotify;

use App\Domain\Soundtrack\Album;

final class SpotifyAlbums
{
    /**
     * @param iterable<array<string, mixed>|null> $albums as Spotify gives them
     *
     * @return list<Album> without duplicates
     */
    public static function fromApi(iterable $albums): array
    {
        $result = [];
        foreach ($albums as $album) {
            // Local files and removed albums come without a URI
            if (isset($album['uri'], $album['name'])) {
                $result[$album['uri']] ??= new Album(
                    $album['uri'],
                    $album['name'],
                    $album['external_urls']['spotify'] ?? '',
                    $album['images'][0]['url'] ?? null,
                );
            }
        }

        return array_values($result);
    }
}
