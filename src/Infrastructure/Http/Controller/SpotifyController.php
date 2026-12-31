<?php

namespace App\Infrastructure\Http\Controller;

use App\Application\Soundtrack\ExternalServiceUnavailable;
use App\Domain\Auth\User;
use App\Infrastructure\Spotify\Account\SpotifyAccounts;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/spotify', methods: ['GET'])]
class SpotifyController extends AbstractController
{
    private const STATE = 'spotify_state';

    #[Route('/login', name: 'app_spotify_login')]
    public function login(Request $request, SpotifyAccounts $accounts): RedirectResponse
    {
        // Spotify sends the state back: it proves that this browser started the linking
        $state = bin2hex(random_bytes(16));
        $request->getSession()->set(self::STATE, $state);

        return new RedirectResponse($accounts->authorizationUrl($state, $this->redirectUri()));
    }

    #[Route('/callback', name: 'app_spotify_callback')]
    public function callback(#[CurrentUser] User $user, Request $request, SpotifyAccounts $accounts, LoggerInterface $logger): RedirectResponse
    {
        $expectedState = $request->getSession()->remove(self::STATE);
        $state = $request->query->getString('state');
        $code = $request->query->getString('code');
        if (!is_string($expectedState) || !hash_equals($expectedState, $state) || '' === $code) {
            return new RedirectResponse('/?spotify=error');
        }

        try {
            $accounts->link($user->getSteamId(), $code, $this->redirectUri());
        } catch (ExternalServiceUnavailable $e) {
            $logger->error('The Spotify account could not be linked.', ['exception' => $e]);

            return new RedirectResponse('/?spotify=error');
        }

        return new RedirectResponse('/');
    }

    private function redirectUri(): string
    {
        return $this->generateUrl('app_spotify_callback', referenceType: UrlGeneratorInterface::ABSOLUTE_URL);
    }
}
