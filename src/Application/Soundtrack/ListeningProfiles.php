<?php

namespace App\Application\Soundtrack;

use App\Domain\Soundtrack\ListeningProfile;

interface ListeningProfiles
{
    /**
     * @throws MusicAccountNotLinked
     * @throws ExternalServiceUnavailable
     */
    public function of(string $steamId): ListeningProfile;
}
