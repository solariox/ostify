<?php

namespace App\Tests\Unit\Infrastructure;

use App\Infrastructure\Spotify\Account\TokenCipher;
use PHPUnit\Framework\TestCase;

final class TokenCipherTest extends TestCase
{
    public function testItOnlyDecryptsWithTheSameSecret(): void
    {
        $encrypted = (new TokenCipher('secret'))->encrypt('token');

        self::assertStringNotContainsString('token', $encrypted);
        self::assertSame('token', (new TokenCipher('secret'))->decrypt($encrypted));
        self::assertNull((new TokenCipher('other secret'))->decrypt($encrypted));
    }
}
