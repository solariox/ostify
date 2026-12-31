<?php

namespace App\Tests\Functional;

use App\Domain\Auth\User;
use App\Infrastructure\DataFixtures\UserFactory;
use App\Tests\Support\FakeExternalApis;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
final class SteamLoginTest extends WebTestCase
{
    private const STEAM_ID = '76561197960287930';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        FakeExternalApis::reset();
        $this->client = self::createClient();
    }

    public function testFirstLoginCreatesTheUserAndLogsThemIn(): void
    {
        $this->returnFromSteam();

        self::assertResponseRedirects('/');
        UserFactory::assert()->count(1, ['steamId' => self::STEAM_ID]);
        self::assertSame(self::STEAM_ID, $this->loggedInSteamId());
    }

    public function testReturningUserIsLoggedInWithoutBeingDuplicated(): void
    {
        UserFactory::createOne(['steamId' => self::STEAM_ID]);

        $this->returnFromSteam();

        self::assertResponseRedirects('/');
        UserFactory::assert()->count(1);
        self::assertSame(self::STEAM_ID, $this->loggedInSteamId());
    }

    public function testLoginRefusedBySteamGoesBackToTheLoginPage(): void
    {
        FakeExternalApis::$steamConfirmsLogin = false;

        $this->returnFromSteam();

        self::assertResponseRedirects('/login?error=steam');
        UserFactory::assert()->empty();
        self::assertNull($this->loggedInSteamId());
    }

    #[DataProvider('foreignReturnUrls')]
    public function testResponseIssuedForAnotherSiteIsRejected(string $returnTo): void
    {
        $this->returnFromSteam(['openid.return_to' => $returnTo]);

        self::assertResponseStatusCodeSame(400);
        UserFactory::assert()->empty();
        self::assertNull($this->loggedInSteamId());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function foreignReturnUrls(): iterable
    {
        yield 'another host' => ['https://evil.example/steam/callback'];
        yield 'our host used as a prefix' => ['http://localhost.evil.example/steam/callback'];
        yield 'another path' => ['http://localhost/other'];
    }

    public function testLoginSendsToSteamWithOurCallbackUrl(): void
    {
        $this->client->request('GET', '/steam/login');

        $location = (string) $this->client->getResponse()->headers->get('Location');
        self::assertStringStartsWith('https://steamcommunity.com/openid/login?', $location);
        parse_str((string) parse_url($location, \PHP_URL_QUERY), $query);
        self::assertSame('http://localhost/steam/callback', $query['openid_return_to']);
    }

    public function testLogout(): void
    {
        $this->client->loginUser(UserFactory::createOne());

        $this->client->request('GET', '/logout');

        self::assertResponseRedirects();
        self::assertNull($this->loggedInSteamId());
    }

    /**
     * @param array<string, string> $overrides
     */
    private function returnFromSteam(array $overrides = []): void
    {
        $this->client->request('GET', '/steam/callback?'.http_build_query($overrides + [
            'openid.ns' => 'http://specs.openid.net/auth/2.0',
            'openid.mode' => 'id_res',
            'openid.op_endpoint' => 'https://steamcommunity.com/openid/login',
            'openid.claimed_id' => 'https://steamcommunity.com/openid/id/'.self::STEAM_ID,
            'openid.identity' => 'https://steamcommunity.com/openid/id/'.self::STEAM_ID,
            'openid.return_to' => 'http://localhost/steam/callback',
            'openid.response_nonce' => '2026-12-30T09:00:00Znonce',
            'openid.assoc_handle' => '1234567890',
            'openid.signed' => 'signed,op_endpoint,claimed_id,identity,return_to,response_nonce,assoc_handle',
            'openid.sig' => 'c2lnbmF0dXJl',
        ]));
    }

    private function loggedInSteamId(): ?string
    {
        $user = self::getContainer()->get('security.token_storage')->getToken()?->getUser();

        return $user instanceof User ? $user->getSteamId() : null;
    }
}
