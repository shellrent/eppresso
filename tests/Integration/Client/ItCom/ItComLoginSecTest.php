<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client\ItCom;

use Eppresso\Client\EppClient;
use Eppresso\Client\ItComClient;
use Eppresso\Enum\LoginSecEventLevel;
use Eppresso\Enum\LoginSecEventType;
use Eppresso\Tests\Support\Log\ArrayLogger;
use Eppresso\Tests\Support\Tls\SessionTestServer;
use Eppresso\Tests\Support\Tls\TestCertificates;
use Eppresso\Transport\TlsOptions;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * The API key in the Login Security Extension (.it.com manual v1.9 §2, RFC 8807), against
 * a local EPP server over TLS.
 */
final class ItComLoginSecTest extends TestCase
{
    private const string API_KEY = 'it-com-api-key-0123456789abcdef0123456789';

    private static TestCertificates $certificates;

    private SessionTestServer $server;
    private ArrayLogger $logger;

    public static function setUpBeforeClass(): void
    {
        self::$certificates = TestCertificates::create();
    }

    public static function tearDownAfterClass(): void
    {
        self::$certificates->remove();
    }

    protected function setUp(): void
    {
        $this->logger = new ArrayLogger();
    }

    protected function tearDown(): void
    {
        if (isset($this->server)) {
            $this->server->stop();
        }
    }

    public function testTheApiKeyTravelsInTheExtensionAndNeverInPw(): void
    {
        $client = ItComClient::overTls($this->tls('loginsec'), 'registrar', self::API_KEY, logger: $this->logger);

        $client->keepAlive();
        $client->close();

        $login = $this->server->stats()['logins'][0];
        self::assertSame('[LOGIN-SECURITY]', $login['pw']);
        self::assertSame(self::API_KEY, $login['loginSecPw']);
        self::assertContains(RfcNamespaces::LOGIN_SEC, $login['extURIs']);
    }

    public function testExpiryEventsReachTheCallerAndTheLog(): void
    {
        $client = ItComClient::overTls($this->tls('loginsec'), 'registrar', self::API_KEY, logger: $this->logger);

        $client->keepAlive();
        $response = $client->getLastLoginResponse();
        self::assertNotNull($response);
        $events = $response->loginSecEvents;
        $client->close();

        self::assertCount(2, $events);
        self::assertSame(LoginSecEventType::Password, $events[0]->type());
        self::assertSame(LoginSecEventLevel::Warning, $events[0]->level());
        self::assertSame('2026-11-29T10:00:00+00:00', $events[0]->exDate?->format(\DATE_ATOM));
        self::assertSame('Password expiration soon', $events[0]->message);
        self::assertSame(LoginSecEventType::Certificate, $events[1]->type());
        self::assertTrue($events[1]->isError());

        self::assertSame(
            ['loginSec password warning (expires 2026-11-29T10:00:00+00:00): Password expiration soon'],
            array_column($this->logger->at(LogLevel::WARNING), 'message'),
        );
        self::assertSame(
            ['loginSec certificate error (expires 2026-11-20T00:00:00+00:00)'],
            array_column($this->logger->at(LogLevel::ERROR), 'message'),
        );
        self::assertSame('sv-login', $this->logger->at(LogLevel::WARNING)[0]['context']['svTRID']);
    }

    public function testTheApiKeyNeverReachesTheLog(): void
    {
        $client = ItComClient::overTls($this->tls('loginsec'), 'registrar', self::API_KEY, logger: $this->logger);

        $client->keepAlive();
        $client->close();

        $log = json_encode($this->logger->records, JSON_THROW_ON_ERROR);
        self::assertStringContainsString('loginSec:pw', $log, 'The login request is in the debug log.');
        self::assertStringNotContainsString(self::API_KEY, $log);
    }

    public function testWithoutTheExtensionInTheGreetingTheApiKeyGoesInPw(): void
    {
        $client = ItComClient::overTls($this->tls('normal'), 'registrar', self::API_KEY, logger: $this->logger);

        $client->keepAlive();
        $client->close();

        $login = $this->server->stats()['logins'][0];
        self::assertSame(self::API_KEY, $login['pw']);
        self::assertNull($login['loginSecPw']);
        self::assertNotContains(RfcNamespaces::LOGIN_SEC, $login['extURIs']);
        $services = $this->logger->at(LogLevel::WARNING)[0]['context']['services'] ?? null;
        self::assertIsArray($services);
        self::assertContains(RfcNamespaces::LOGIN_SEC, $services);
    }

    public function testLoginSecCanBeTurnedOff(): void
    {
        $client = ItComClient::overTls(
            $this->tls('loginsec'),
            'registrar',
            self::API_KEY,
            logger:   $this->logger,
            loginSec: false,
        );

        $client->keepAlive();
        $client->close();

        $login = $this->server->stats()['logins'][0];
        self::assertSame(self::API_KEY, $login['pw']);
        self::assertNotContains(RfcNamespaces::LOGIN_SEC, $login['extURIs']);
    }

    public function testTheGenericClientUsesLoginSecOnRequest(): void
    {
        $client = EppClient::overTls($this->tls('loginsec'), 'registrar', self::API_KEY, loginSec: true);

        $client->keepAlive();
        $client->close();

        $login = $this->server->stats()['logins'][0];
        self::assertSame('[LOGIN-SECURITY]', $login['pw']);
        self::assertSame(self::API_KEY, $login['loginSecPw']);
        self::assertSame([RfcNamespaces::LOGIN_SEC], $login['extURIs']);
    }

    public function testTheGenericClientDoesNotUseLoginSecByDefault(): void
    {
        $client = EppClient::overTls($this->tls('loginsec'), 'registrar', 'secret123');

        $client->keepAlive();
        $client->close();

        $login = $this->server->stats()['logins'][0];
        self::assertSame('secret123', $login['pw']);
        self::assertSame([], $login['extURIs']);
    }

    public function testAnApiKeyShorterThanSixCharactersIsRejectedAtConstruction(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('at least 6 characters long, 5 given');

        ItComClient::overTls($this->tls('loginsec'), 'registrar', 'short');
    }

    public function testTheLiteralLoginSecurityIsRejectedAtConstruction(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('[LOGIN-SECURITY]');

        EppClient::overTls($this->tls('loginsec'), 'registrar', '[LOGIN-SECURITY]');
    }

    private function tls(string $scenario): TlsOptions
    {
        $this->server = new SessionTestServer($scenario, self::$certificates);

        return new TlsOptions(
            '127.0.0.1',
            $this->server->port,
            readTimeout: 5,
            peerName:    'localhost',
            caFile:      self::$certificates->caFile,
        );
    }
}
