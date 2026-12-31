<?php

namespace App\Infrastructure\Http\Controller;

use App\Application\Soundtrack\DiscoverGames;
use App\Application\Soundtrack\FindSoundtracksForPlayer;
use App\Application\Soundtrack\MusicLibrary;
use App\Application\Soundtrack\PlayerDirectory;
use App\Domain\Auth\User;
use App\Infrastructure\Http\Input\SaveAlbumsInput;
use App\Infrastructure\Spotify\Account\SpotifyAccounts;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/me', defaults: ['_format' => 'json'])]
class PlayerController extends AbstractController
{
    #[Route('', name: 'api_me', methods: ['GET'])]
    public function me(#[CurrentUser] User $user, PlayerDirectory $players, SpotifyAccounts $spotifyAccounts): JsonResponse
    {
        $player = $players->find($user->getSteamId());

        return $this->json([
            'steamId' => $user->getSteamId(),
            'name' => $player?->name ?? $user->getSteamId(),
            'avatarUrl' => $player?->avatarUrl,
            'spotifyLinked' => $spotifyAccounts->isLinked($user->getSteamId()),
        ]);
    }

    #[Route('/soundtracks', name: 'api_soundtracks', methods: ['GET'])]
    public function soundtracks(
        #[CurrentUser] User $user,
        FindSoundtracksForPlayer $findSoundtracks,
        #[MapQueryParameter(options: ['min_range' => 1, 'max_range' => 10000])] int $page = 1,
    ): JsonResponse {
        return $this->json($findSoundtracks($user->getSteamId(), $page));
    }

    #[Route('/discoveries', name: 'api_discoveries', methods: ['GET'])]
    public function discoveries(#[CurrentUser] User $user, DiscoverGames $discoverGames): JsonResponse
    {
        return $this->json($discoverGames($user->getSteamId()));
    }

    #[Route('/library', name: 'api_library_save', methods: ['POST'])]
    public function save(#[CurrentUser] User $user, #[MapRequestPayload] SaveAlbumsInput $input, MusicLibrary $library): Response
    {
        $library->save($user->getSteamId(), array_values(array_unique($input->uris)));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    #[Route('/spotify', name: 'api_spotify_unlink', methods: ['DELETE'])]
    public function unlinkSpotify(#[CurrentUser] User $user, SpotifyAccounts $spotifyAccounts): Response
    {
        $spotifyAccounts->unlink($user->getSteamId());

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
