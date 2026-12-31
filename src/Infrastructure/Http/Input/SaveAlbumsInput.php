<?php

namespace App\Infrastructure\Http\Input;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SaveAlbumsInput
{
    /**
     * @param list<string> $uris
     */
    public function __construct(
        #[Assert\Count(min: 1, max: 100)]
        #[Assert\All([new Assert\Regex('/^spotify:album:[0-9A-Za-z]{22}$/D')])]
        public array $uris,
    ) {
    }
}
