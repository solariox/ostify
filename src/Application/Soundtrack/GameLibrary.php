<?php

namespace App\Application\Soundtrack;

use App\Domain\Soundtrack\Game;

interface GameLibrary
{
    /**
     * @return list<Game> empty when the player owns no game or hides their library
     *
     * @throws ExternalServiceUnavailable
     */
    public function gamesOf(string $steamId): array;
}
