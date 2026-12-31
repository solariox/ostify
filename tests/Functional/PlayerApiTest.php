<?php

namespace App\Tests\Functional;

use App\Domain\Auth\User;
use App\Infrastructure\DataFixtures\UserFactory;
use App\Infrastructure\Spotify\Account\SpotifyAccount;
use App\Tests\Support\FakeExternalApis;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
final class PlayerApiTest extends WebTestCase
{
    private KernelBrowser $client;
    private User $user;

    protected function setUp(): void
    {
        FakeExternalApis::reset();
        $this->client = self::createClient();
        // Keeps the in-memory cache between the requests of a test
        $this->client->disableReboot();
        $this->user = UserFactory::createOne();
    }

    #[TestWith(['GET', '/api/me'])]
    #[TestWith(['GET', '/api/me/soundtracks'])]
    #[TestWith(['GET', '/api/me/discoveries'])]
    #[TestWith(['POST', '/api/me/library'])]
    #[TestWith(['DELETE', '/api/me/spotify'])]
    #[TestWith(['GET', '/spotify/login'])]
    #[TestWith(['GET', '/spotify/callback?code=code&state=state'])]
    public function testVisitorsAreRefused(string $method, string $url): void
    {
        $this->client->request($method, $url);

        self::assertResponseStatusCodeSame(401);
    }

    public function testItGivesTheLoggedInPlayer(): void
    {
        $this->client->loginUser($this->user);

        self::assertSame([
            'steamId' => $this->user->getSteamId(),
            'name' => 'Gordon',
            'avatarUrl' => 'https://example.com/avatar.jpg',
            'spotifyLinked' => false,
        ], $this->getJson('/api/me'));
    }

    public function testSoundtracksWorkWithoutSpotifyAccount(): void
    {
        $this->client->loginUser($this->user);

        self::assertSame([
            'items' => [[
                'game' => [
                    'id' => '504230',
                    'name' => 'Celeste',
                    'playtimeMinutes' => 90,
                    'imageUrl' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/504230/header.jpg',
                ],
                'status' => 'missing',
                'albums' => [[
                    'album' => [
                        'uri' => FakeExternalApis::CELESTE,
                        'name' => 'Celeste (Original Soundtrack)',
                        'url' => 'https://example.com/album',
                        'imageUrl' => 'https://example.com/cover.jpg',
                    ],
                    'saved' => false,
                    'listened' => false,
                ]],
            ]],
            'total' => 1,
            'nextPage' => null,
        ], $this->getJson('/api/me/soundtracks'));

        $this->client->request('GET', '/api/me/discoveries');
        self::assertResponseStatusCodeSame(409);
    }

    public function testFromLinkingSpotifyToSavingASoundtrack(): void
    {
        $this->client->loginUser($this->user);

        $this->linkSpotify();

        self::assertResponseRedirects('/');
        $account = self::getContainer()->get(EntityManagerInterface::class)->find(SpotifyAccount::class, $this->user->getSteamId());
        self::assertInstanceOf(SpotifyAccount::class, $account);
        self::assertNotSame('refresh', $account->encryptedRefreshToken);
        self::assertTrue($this->getJson('/api/me')['spotifyLinked']);
        self::assertSame('listened', $this->getJson('/api/me/soundtracks')['items'][0]['status']);
        self::assertSame(['Hades'], array_column($this->getJson('/api/me/discoveries'), 'gameName'));

        $this->client->jsonRequest('POST', '/api/me/library', ['uris' => [FakeExternalApis::CELESTE]]);

        self::assertResponseStatusCodeSame(204);
        self::assertSame([FakeExternalApis::CELESTE], FakeExternalApis::$savedUris);
        self::assertSame('in_library', $this->getJson('/api/me/soundtracks')['items'][0]['status']);
    }

    public function testUnlinkingSpotify(): void
    {
        $this->client->loginUser($this->user);
        $this->linkSpotify();

        $this->client->request('DELETE', '/api/me/spotify');

        self::assertResponseStatusCodeSame(204);
        self::assertFalse($this->getJson('/api/me')['spotifyLinked']);
    }

    public function testAnAccessRevokedOnSpotifyUnlinksTheAccount(): void
    {
        $this->client->loginUser($this->user);
        $this->linkSpotify();
        FakeExternalApis::$spotifyAccessRevoked = true;

        self::assertSame('missing', $this->getJson('/api/me/soundtracks')['items'][0]['status']);
        self::assertFalse($this->getJson('/api/me')['spotifyLinked']);
    }

    #[TestWith(['code=code&state=forged'])]
    #[TestWith(['code=code'])]
    #[TestWith(['error=access_denied&state={state}'])]
    public function testABadSpotifyCallbackLinksNothing(string $query): void
    {
        $this->client->loginUser($this->user);

        $this->linkSpotify($query);

        self::assertResponseRedirects('/?spotify=error');
        self::assertFalse($this->getJson('/api/me')['spotifyLinked']);
    }

    /**
     * @param list<string> $uris
     */
    #[TestWith([[]])]
    #[TestWith([['spotify:track:0000000000000000000000']])]
    #[TestWith([['spotify:album:short,spotify:album:other']])]
    public function testItOnlySavesAlbums(array $uris): void
    {
        $this->client->loginUser($this->user);
        $this->linkSpotify();

        $this->client->jsonRequest('POST', '/api/me/library', ['uris' => $uris]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([], FakeExternalApis::$savedUris);
    }

    public function testASpotifyFailureIsReportedAs503(): void
    {
        FakeExternalApis::$spotifyWorks = false;
        $this->client->loginUser($this->user);

        $this->client->request('GET', '/api/me/soundtracks');

        self::assertResponseStatusCodeSame(503);
        self::assertJson((string) $this->client->getResponse()->getContent());
    }

    private function linkSpotify(string $callback = 'code=code&state={state}'): void
    {
        $this->client->request('GET', '/spotify/login');
        $location = (string) $this->client->getResponse()->headers->get('Location');
        self::assertStringStartsWith('https://accounts.spotify.com/authorize?', $location);
        parse_str((string) parse_url($location, \PHP_URL_QUERY), $query);
        self::assertSame('http://localhost/spotify/callback', $query['redirect_uri']);

        $this->client->request('GET', '/spotify/callback?'.str_replace('{state}', $query['state'], $callback));
    }

    /**
     * @return array<mixed>
     */
    private function getJson(string $url): array
    {
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();

        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
