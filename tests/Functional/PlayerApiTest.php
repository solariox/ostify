<?php

namespace App\Tests\Functional;

use App\Infrastructure\DataFixtures\UserFactory;
use App\Tests\Support\FakeExternalApis;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
final class PlayerApiTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        FakeExternalApis::reset();
        $this->client = self::createClient();
    }

    #[TestWith(['/api/me'])]
    #[TestWith(['/api/me/soundtracks'])]
    public function testVisitorsAreRefused(string $url): void
    {
        $this->client->request('GET', $url);

        self::assertResponseStatusCodeSame(401);
    }

    public function testItGivesTheLoggedInPlayer(): void
    {
        $user = UserFactory::createOne();
        $this->client->loginUser($user);

        self::assertSame([
            'steamId' => $user->getSteamId(),
            'name' => 'Gordon',
            'avatarUrl' => 'https://example.com/avatar.jpg',
        ], $this->getJson('/api/me'));
    }

    public function testItGivesTheSoundtracksOfThePlayer(): void
    {
        $this->client->loginUser(UserFactory::createOne());

        self::assertSame([[
            'game' => ['name' => 'Celeste'],
            'albums' => [[
                'name' => 'Celeste (Original Soundtrack)',
                'url' => 'https://example.com/album',
                'uri' => 'spotify:album:1',
            ]],
        ]], $this->getJson('/api/me/soundtracks'));
    }

    public function testASpotifyFailureIsReportedAs503(): void
    {
        FakeExternalApis::$spotifyWorks = false;
        $this->client->loginUser(UserFactory::createOne());

        $this->client->request('GET', '/api/me/soundtracks');

        self::assertResponseStatusCodeSame(503);
        self::assertJson($this->client->getResponse()->getContent());
    }

    private function getJson(string $url): array
    {
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();

        return json_decode($this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
