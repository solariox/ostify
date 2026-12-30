<?php

namespace App\Application\Soundtrack;

use App\Domain\Soundtrack\Player;

interface PlayerDirectory
{
    /**
     * @throws ExternalServiceUnavailable
     */
    public function find(string $steamId): ?Player;
}
