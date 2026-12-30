<?php

namespace App\Infrastructure\Spotify\Account;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Encrypts the refresh tokens: a leaked database alone does not give access to the Spotify accounts.
 */
final readonly class TokenCipher
{
    private string $key;

    public function __construct(#[Autowire('%kernel.secret%')] #[\SensitiveParameter] string $secret)
    {
        $this->key = sodium_crypto_generichash('spotify-token'.$secret, '', \SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
    }

    public function encrypt(#[\SensitiveParameter] string $token): string
    {
        $nonce = random_bytes(\SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return base64_encode($nonce.sodium_crypto_secretbox($token, $nonce, $this->key));
    }

    /**
     * @return string|null null when the token was encrypted with another APP_SECRET
     */
    public function decrypt(string $encrypted): ?string
    {
        $bytes = base64_decode($encrypted);
        $token = sodium_crypto_secretbox_open(
            substr($bytes, \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            substr($bytes, 0, \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            $this->key,
        );

        return false === $token ? null : $token;
    }
}
