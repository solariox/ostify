<?php

namespace App\Application\Soundtrack;

final class MusicAccountNotLinked extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('No music account is linked.');
    }
}
