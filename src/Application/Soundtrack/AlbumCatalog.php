<?php

namespace App\Application\Soundtrack;

use App\Domain\Soundtrack\Album;

interface AlbumCatalog
{
    /**
     * @return list<Album>
     *
     * @throws ExternalServiceUnavailable
     */
    public function search(string $query): array;
}
