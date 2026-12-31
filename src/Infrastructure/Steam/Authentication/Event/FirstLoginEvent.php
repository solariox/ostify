<?php

namespace App\Infrastructure\Steam\Authentication\Event;

class FirstLoginEvent extends CommunityIdAwareEvent
{
    public const NAME = 'app.steam_authentication_bundle.first_login';
}
