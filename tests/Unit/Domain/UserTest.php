<?php

namespace App\Tests\Unit\Domain;

use App\Domain\Auth\User;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    public function testAUserNeedsASteamId(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new User('');
    }
}
