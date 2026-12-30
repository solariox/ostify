<?php

namespace App\Tests\Unit\Infrastructure;

use App\Application\Soundtrack\ExternalServiceUnavailable;
use App\Domain\Soundtrack\Album;
use App\Infrastructure\Spotify\SpotifyAlbumCatalog;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class SpotifyAlbumCatalogTest extends TestCase
{
    public function testItSearchesAlbumsAndReusesTheTokenAndTheResults(): void
    {
        $client = new MockHttpClient([
            new JsonMockResponse(['access_token' => 'token', 'expires_in' => 3600]),
            new JsonMockResponse(['albums' => ['items' => [
                ['name' => 'Celeste OST', 'external_urls' => ['spotify' => 'https://example.com/1'], 'uri' => 'spotify:album:1'],
                null,
            ]]]),
            new JsonMockResponse(['albums' => ['items' => []]]),
        ]);
        $catalog = $this->catalog($client);

        $expected = [new Album('Celeste OST', 'https://example.com/1', 'spotify:album:1')];
        self::assertEquals($expected, $catalog->search('celeste'));
        self::assertEquals($expected, $catalog->search('celeste'));
        self::assertSame([], $catalog->search('rust'));
        self::assertSame(3, $client->getRequestsCount());
    }

    public function testRefusedCredentialsAreReportedAsAnUnavailableService(): void
    {
        $catalog = $this->catalog(new MockHttpClient(new MockResponse('{"error":"invalid_client"}', ['http_code' => 400])));

        $this->expectException(ExternalServiceUnavailable::class);
        $catalog->search('celeste');
    }

    private function catalog(MockHttpClient $client): SpotifyAlbumCatalog
    {
        return new SpotifyAlbumCatalog($client, new ArrayAdapter(), 'id', 'secret');
    }
}
