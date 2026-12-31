<?php

namespace App\Infrastructure\Steam\Authentication\Subscriber;

use App\Domain\Auth\User;
use App\Infrastructure\Steam\Authentication\Event\AuthenticateUserEvent;
use App\Infrastructure\Steam\Authentication\Event\FirstLoginEvent;
use App\Infrastructure\Steam\Authentication\Event\PayloadValidEvent;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class LoadUserSubscriber implements EventSubscriberInterface
{
    /**
     * @param UserProviderInterface<User> $userProvider
     */
    public function __construct(
        private EventDispatcherInterface $eventDispatcher,
        private UserProviderInterface $userProvider,
        private Security $security,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            PayloadValidEvent::NAME => [
                ['onPayloadValid', 10],
            ],
        ];
    }

    public function onPayloadValid(PayloadValidEvent $event): void
    {
        $communityId = $event->getCommunityId();

        try {
            $user = $this->userProvider->loadUserByIdentifier($communityId);
        } catch (UserNotFoundException $e) {
            $this->eventDispatcher->dispatch(new FirstLoginEvent($communityId), FirstLoginEvent::NAME);

            return;
        }
        $this->security->login($user);
        $this->eventDispatcher->dispatch(new AuthenticateUserEvent($user), AuthenticateUserEvent::NAME);
    }
}
