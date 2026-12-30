<?php

namespace App\Http\Controller;

use App\Application\Soundtrack\FindSoundtracksForPlayer;
use App\Application\Soundtrack\PlayerDirectory;
use App\Domain\Auth\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/me', defaults: ['_format' => 'json'], methods: ['GET'])]
class PlayerController extends AbstractController
{
    #[Route('', name: 'api_me')]
    public function me(#[CurrentUser] User $user, PlayerDirectory $players): JsonResponse
    {
        $player = $players->find($user->getSteamId());

        return $this->json([
            'steamId' => $user->getSteamId(),
            'name' => $player?->name ?? $user->getSteamId(),
            'avatarUrl' => $player?->avatarUrl,
        ]);
    }

    #[Route('/soundtracks', name: 'api_soundtracks')]
    public function soundtracks(#[CurrentUser] User $user, FindSoundtracksForPlayer $findSoundtracks): JsonResponse
    {
        return $this->json($findSoundtracks($user->getSteamId()));
    }
}
