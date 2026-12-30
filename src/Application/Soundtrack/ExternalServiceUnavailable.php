<?php

namespace App\Application\Soundtrack;

final class ExternalServiceUnavailable extends \RuntimeException
{
    public static function named(string $service, \Throwable $previous): self
    {
        return new self(sprintf('%s is unavailable.', $service), previous: $previous);
    }
}
