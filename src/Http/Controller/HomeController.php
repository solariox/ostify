<?php

namespace App\Http\Controller;

use App\Application\Soundtrack\ExternalServiceUnavailable;
use App\Application\Soundtrack\FindSoundtracksForPlayer;
use App\Application\Soundtrack\PlayerDirectory;
use App\Domain\Auth\User;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        PlayerDirectory $players,
        FindSoundtracksForPlayer $findSoundtracks,
        LoggerInterface $logger,
    ): Response {
        $player = null;
        $soundtracks = [];
        $error = null;

        $user = $this->getUser();
        if ($user instanceof User) {
            try {
                $player = $players->find($user->getSteamId());
                $soundtracks = $findSoundtracks($user->getSteamId());
            } catch (ExternalServiceUnavailable $e) {
                $logger->error($e->getMessage(), ['exception' => $e]);
                $error = $e->getMessage();
            }
        }

        return $this->render('home/index.html.twig', [
            'player' => $player,
            'soundtracks' => $soundtracks,
            'error' => $error,
        ]);
    }
}
