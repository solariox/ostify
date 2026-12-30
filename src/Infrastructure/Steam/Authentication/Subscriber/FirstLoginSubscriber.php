<?php

namespace App\Infrastructure\Steam\Authentication\Subscriber;

use App\Domain\Auth\User;
use App\Infrastructure\Steam\Authentication\Event\AuthenticateUserEvent;
use App\Infrastructure\Steam\Authentication\Event\FirstLoginEvent;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class FirstLoginSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EntityManagerInterface $entityManager,
        private readonly Security $security,
    ) {
    }

    /**
     * @inheritDoc
     */
    public static function getSubscribedEvents(): array
    {
        return [
            FirstLoginEvent::NAME => 'onFirstLogin',
        ];
    }

    public function onFirstLogin(FirstLoginEvent $event)
    {
        $communityId = $event->getCommunityId();

        $user = new User();
        $user->setSteamId($communityId);
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->security->login($user);
        $this->eventDispatcher->dispatch(new AuthenticateUserEvent($user), AuthenticateUserEvent::NAME);
    }
}
