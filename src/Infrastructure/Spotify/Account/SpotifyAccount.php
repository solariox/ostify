<?php

namespace App\Infrastructure\Spotify\Account;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The Spotify account a player linked. Only the encrypted refresh token is stored.
 */
#[ORM\Entity]
class SpotifyAccount
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column]
        public readonly string $steamId,
        #[ORM\Column(type: Types::TEXT)]
        public string $encryptedRefreshToken,
    ) {
    }
}
