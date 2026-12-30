<?php

namespace App\Infrastructure\DataFixtures;

use App\Domain\Auth\User;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<User>
 */
final class UserFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return User::class;
    }

    protected function defaults(): array
    {
        return [
            'steamId' => self::faker()->unique()->numerify('7656119##########'),
        ];
    }
}
