<?php

namespace App\Infrastructure\Steam\Authentication\Subscriber;

use App\Domain\Auth\User;
use App\Infrastructure\Steam\Authentication\Event\AuthenticateUserEvent;
use App\Infrastructure\Steam\Authentication\Event\FirstLoginEvent;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class FirstLoginSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EntityManagerInterface $entityManager,
        private readonly Security $security,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            FirstLoginEvent::NAME => 'onFirstLogin',
        ];
    }

    public function onFirstLogin(FirstLoginEvent $event): void
    {
        $user = new User($event->getCommunityId());
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->security->login($user);
        $this->eventDispatcher->dispatch(new AuthenticateUserEvent($user), AuthenticateUserEvent::NAME);
    }
}
