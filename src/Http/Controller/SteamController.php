<?php

namespace App\Http\Controller;

use App\Infrastructure\Steam\Authentication\DTO\SteamCallbackDto;
use App\Infrastructure\Steam\Authentication\Event\CallbackReceivedEvent;
use App\Infrastructure\Steam\Authentication\Exception\SteamAuthenticationException;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[Route('/steam')]
class SteamController extends AbstractController
{
    #[Route(path: '/callback')]
    public function callback(
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)] SteamCallbackDto $callback,
        EventDispatcherInterface $eventDispatcher,
        UrlGeneratorInterface $urlGenerator,
    ): Response {
        try {
            $eventDispatcher->dispatch(new CallbackReceivedEvent($callback), CallbackReceivedEvent::NAME);
        } catch (SteamAuthenticationException $e) {
            $this->addFlash(
                'error',
                'Steam account could not be linked!'
            );

            return new RedirectResponse($urlGenerator->generate('app_home'));
        }
        $this->addFlash(
            'notice',
            'Steam account linked successfully!'
        );
        return new RedirectResponse($urlGenerator->generate('app_home'));
    }
}
