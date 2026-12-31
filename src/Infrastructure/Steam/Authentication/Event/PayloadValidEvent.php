<?php

namespace App\Infrastructure\Steam\Authentication\Event;

class PayloadValidEvent extends CommunityIdAwareEvent
{
    public const NAME = 'app.steam_authentication_bundle.payload_valid';
}
