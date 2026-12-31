<?php

namespace App\Infrastructure\Steam\Authentication\Event;

use Symfony\Component\Security\Core\User\UserInterface;

class AuthenticateUserEvent extends CommunityIdAwareEvent
{
    public const NAME = 'app.steam_authentication_bundle.authenticate_user';

    public function __construct(protected UserInterface $user)
    {
    }

    public function getUser(): UserInterface
    {
        return $this->user;
    }
}
