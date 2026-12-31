<?php

namespace App\Infrastructure\Steam\Authentication\Event;

use App\Infrastructure\Steam\Authentication\DTO\SteamCallbackDto;
use Symfony\Contracts\EventDispatcher\Event;

class CallbackReceivedEvent extends Event
{
    public const NAME = 'app.steam_authentication_bundle.callback_received';

    public function __construct(protected SteamCallbackDto $steamCallback)
    {
    }

    public function getSteamCallback(): SteamCallbackDto
    {
        return $this->steamCallback;
    }
}
