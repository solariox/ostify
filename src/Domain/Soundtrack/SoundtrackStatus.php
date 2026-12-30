<?php

namespace App\Domain\Soundtrack;

enum SoundtrackStatus: string
{
    case InLibrary = 'in_library';
    /** The player listens to it, but did not save it */
    case Listened = 'listened';
    case Missing = 'missing';
    case NotFound = 'not_found';
}
