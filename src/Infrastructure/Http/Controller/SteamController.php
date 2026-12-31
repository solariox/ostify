<?php

namespace App\Infrastructure\Http\Controller;

use App\Infrastructure\Steam\Authentication\DTO\SteamCallbackDto;
use App\Infrastructure\Steam\Authentication\Event\CallbackReceivedEvent;
use App\Infrastructure\Steam\Authentication\Exception\SteamAuthenticationException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

#[Route('/steam')]
class SteamController extends AbstractController
{
    #[Route(path: '/login', name: 'app_steam_login', methods: ['GET'])]
    public function login(Request $request, UrlGeneratorInterface $urlGenerator): RedirectResponse
    {
        return new RedirectResponse('https://steamcommunity.com/openid/login?'.http_build_query([
            'openid.ns' => 'http://specs.openid.net/auth/2.0',
            'openid.mode' => 'checkid_setup',
            'openid.identity' => 'http://specs.openid.net/auth/2.0/identifier_select',
            'openid.claimed_id' => 'http://specs.openid.net/auth/2.0/identifier_select',
            'openid.realm' => $request->getSchemeAndHttpHost(),
            'openid.return_to' => $urlGenerator->generate('app_steam_callback', [], UrlGeneratorInterface::ABSOLUTE_URL),
        ]));
    }

    #[Route(path: '/callback', name: 'app_steam_callback', methods: ['GET'])]
    public function callback(
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)] SteamCallbackDto $callback,
        EventDispatcherInterface $eventDispatcher,
    ): RedirectResponse {
        try {
            $eventDispatcher->dispatch(new CallbackReceivedEvent($callback), CallbackReceivedEvent::NAME);
        } catch (SteamAuthenticationException) {
            return new RedirectResponse('/login?error=steam');
        }

        return new RedirectResponse('/');
    }
}
