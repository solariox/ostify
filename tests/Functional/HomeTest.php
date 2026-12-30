<?php

namespace App\Tests\Functional;

use App\Infrastructure\DataFixtures\UserFactory;
use App\Tests\Support\FakeExternalApis;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
final class HomeTest extends WebTestCase
{
    protected function setUp(): void
    {
        FakeExternalApis::reset();
    }

    public function testVisitorsDoNotTriggerAnyExternalCall(): void
    {
        FakeExternalApis::$spotifyWorks = false;

        self::createClient()->request('GET', '/');

        self::assertResponseIsSuccessful();
    }

    public function testAPlayerSeesTheSoundtracksOfTheirGames(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::createOne());

        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h2', 'Gordon');
        self::assertSelectorTextContains('h4', 'Celeste');
        self::assertSelectorCount(1, 'li');
        self::assertSelectorTextContains('li', 'Celeste (Original Soundtrack)');
    }

    public function testASpotifyFailureDoesNotBreakThePage(): void
    {
        FakeExternalApis::$spotifyWorks = false;
        $client = self::createClient();
        $client->loginUser(UserFactory::createOne());

        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.error', 'Spotify is unavailable.');
    }
}
