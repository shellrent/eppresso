<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client;

use Eppresso\Client\EppClient;
use Eppresso\Client\EuridClient;
use Eppresso\Client\RegistroItClient;
use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Command\Domain\DomainCreate;
use Eppresso\Command\Domain\DomainInfo;
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Concurrency\ConcurrencyLimiterInterface;
use Eppresso\Concurrency\FileSemaphore;
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\EppConcurrencyException;
use Eppresso\Exception\EppOutcomeUnknownException;
use Eppresso\Model\Period;
use Eppresso\Tests\Support\Log\ArrayLogger;
use Eppresso\Tests\Support\Tls\SessionTestServer;
use Eppresso\Tests\Support\Tls\TestCertificates;
use Eppresso\Transport\TlsOptions;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * The connection-bound session of the TCP registries (ADR 0001), against a local EPP server
 * over TLS.
 */
final class TcpSessionTest extends TestCase
{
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

    public function testOneConnectionAndOneLoginForEveryCommand(): void
    {
        $client = $this->client('normal');

        $client->executeRaw(new DomainCheck(['a.com']));
        $client->executeRaw(new DomainInfo('a.com'));
        $client->executeRaw(new DomainCheck(['b.com']));
        self::assertTrue($client->getSessionState()->loggedIn);
        $client->close();

        $stats = $this->server->stats();
        self::assertSame(1, $stats['connections']);
        self::assertCount(1, $stats['logins']);
        self::assertSame(['domain:check', 'domain:info', 'domain:check'], $stats['commands']);
        self::assertSame(1, $stats['logouts']);
        self::assertFalse($client->getSessionState()->loggedIn);
        self::assertSame('no session', $this->logger->at(LogLevel::INFO)[0]['context']['trigger']);
    }

    public function testDestroyingTheClientLogsOut(): void
    {
        $client = $this->client('normal');
        $client->executeRaw(new DomainCheck(['a.com']));

        unset($client);

        self::assertSame(1, $this->server->stats()['logouts']);
    }

    public function testHelloDoesNotLogInAndTheSameConnectionIsUsedAfterwards(): void
    {
        $client = $this->client('normal');

        $greeting = $client->hello();
        $client->executeRaw(new DomainCheck(['a.com']));

        self::assertSame('Session test server', $greeting->svID);
        $stats = $this->server->stats();
        self::assertSame(1, $stats['connections']);
        self::assertCount(1, $stats['logins']);
    }

    public function testAnIdleConnectionIsCheckedWithHelloBeforeTheNextCommand(): void
    {
        $client = $this->client('normal', keepAliveAfter: 1);

        $client->executeRaw(new DomainCheck(['a.com']));
        sleep(2);
        $client->executeRaw(new DomainCheck(['b.com']));

        self::assertSame(['domain:check', 'hello', 'domain:check'], $this->server->stats()['commands']);
    }

    public function testKeepAliveSendsHello(): void
    {
        $client = $this->client('normal');

        $client->keepAlive();

        $stats = $this->server->stats();
        self::assertCount(1, $stats['logins']);
        self::assertSame(['hello'], $stats['commands']);
    }

    public function testAConnectionClosedWhileIdleIsReopenedBeforeSending(): void
    {
        $client = $this->client('drop-idle');

        $client->executeRaw(new DomainCheck(['a.com']));
        usleep(200_000); // the server has closed the connection
        $client->executeRaw(new DomainCreate($this->domain()));

        $stats = $this->server->stats();
        self::assertSame(2, $stats['connections']);
        self::assertSame(['domain:check', 'domain:create'], $stats['commands'], 'The create was sent once.');
        self::assertSame(
            ['no session', 'connection lost'],
            array_column(array_column($this->logins(), 'context'), 'trigger'),
        );
    }

    public function testHelloOnAClosedConnectionEndsTheSessionAndTheNextCommandLogsIn(): void
    {
        $client = $this->client('drop-idle');

        $client->executeRaw(new DomainCheck(['a.com']));
        usleep(200_000); // the server has closed the connection
        $client->hello(); // reconnects without a login
        $client->executeRaw(new DomainCreate($this->domain()));

        $stats = $this->server->stats();
        self::assertSame(2, $stats['connections']);
        self::assertCount(2, $stats['logins'], 'The new connection was logged in before the command.');
        self::assertSame(['domain:check', 'domain:create'], $stats['commands']);
        self::assertSame(2, $stats['logins'][1]['connection']);
    }

    public function testAEuridSessionEndedByTheServerLogsInAgainAndSendsTheCommandOnce(): void
    {
        $this->server = new SessionTestServer('eurid-kick', self::$certificates);
        $client       = EuridClient::overTls(
            tls:      new TlsOptions(
                '127.0.0.1',
                $this->server->port,
                readTimeout: 5,
                peerName:    'localhost',
                caFile:      self::$certificates->caFile,
            ),
            login:    'registrar',
            password: 'secret123',
            logger:   $this->logger,
        );

        $client->domainCheck(['a.eu']);
        $client->domainCheck(['b.eu']); // 2201 "Not logged in.": a new session, then the check again
        $client->close();

        $stats = $this->server->stats();
        self::assertSame(2, $stats['connections']);
        self::assertCount(2, $stats['logins']);
        self::assertSame(['domain:check', 'domain:check', 'domain:check'], $stats['commands']);
        self::assertSame(
            ['no session', 'session not open'],
            array_column(array_column($this->logins(), 'context'), 'trigger'),
        );
    }

    public function testARetrySafeCommandIsSentAgainWhenItsOutcomeIsUnknown(): void
    {
        $client = $this->client('drop-after-request');

        $client->executeRaw(new DomainInfo('a.com'));

        $stats = $this->server->stats();
        self::assertSame(2, $stats['connections']);
        self::assertSame(['domain:info', 'domain:info'], $stats['commands']);
    }

    public function testAnUnsafeCommandIsNeverSentAgainWhenItsOutcomeIsUnknown(): void
    {
        $client = $this->client('drop-after-request');

        try {
            $client->executeRaw(new DomainCreate($this->domain()));
            self::fail('EppOutcomeUnknownException expected.');
        } catch (EppOutcomeUnknownException $e) {
            self::assertSame('domain:create', $e->command);
            self::assertNotNull($e->clTRID);
        }

        self::assertSame(['domain:create'], $this->server->stats()['commands']);
        self::assertFalse($client->getSessionState()->loggedIn);

        $client->executeRaw(new DomainCheck(['a.com']));
        self::assertSame(2, $this->server->stats()['connections'], 'The next command opens a new session.');
    }

    public function testAClosingCodeEndsTheSession(): void
    {
        $client = $this->client('closing-2500');

        try {
            $client->executeRaw(new DomainCheck(['a.com']));
            self::fail('EppCommandException expected.');
        } catch (EppCommandException $e) {
            self::assertSame(2500, $e->resultCode);
        }
        $client->executeRaw(new DomainCheck(['b.com']));

        self::assertSame(2, $this->server->stats()['connections']);
        self::assertSame('EPP session closed by the server', $this->logger->at(LogLevel::INFO)[1]['message']);
    }

    public function testARejectedLoginClosesTheConnectionAndReleasesTheSlot(): void
    {
        $limiter = $this->semaphore(1);
        $client  = $this->client('normal', password: 'wrong', limiter: $limiter);

        try {
            $client->executeRaw(new DomainCheck(['a.com']));
            self::fail('EppCommandException expected.');
        } catch (EppCommandException $e) {
            self::assertSame(2200, $e->resultCode);
        }

        $other = $this->client('normal', limiter: $limiter, startServer: false);
        $other->executeRaw(new DomainCheck(['a.com']));
        self::assertSame(2, $this->server->stats()['connections']);
    }

    public function testTheConnectionHoldsItsSlotUntilItCloses(): void
    {
        $first  = $this->client('normal', limiter: $this->semaphore(1, waitTimeout: 0.3));
        $second = $this->client('normal', limiter: $this->semaphore(1, waitTimeout: 0.3), startServer: false);
        $first->executeRaw(new DomainCheck(['a.com']));

        try {
            $second->executeRaw(new DomainCheck(['b.com']));
            self::fail('EppConcurrencyException expected.');
        } catch (EppConcurrencyException) {
        }

        $first->close();
        $second->executeRaw(new DomainCheck(['b.com']));
        self::assertSame(2, $this->server->stats()['connections']);
    }

    public function testProcessesNeverOpenMoreConnectionsThanTheSlots(): void
    {
        $this->server = new SessionTestServer('slow', self::$certificates);
        $workers      = [];

        for ($i = 0; $i < 5; $i++) {
            $process = proc_open(
                [
                    PHP_BINARY,
                    dirname(__DIR__, 2) . '/Support/Tls/tcp-session-worker.php',
                    (string) $this->server->port,
                    self::$certificates->caFile,
                    self::$certificates->directory,
                    '2',
                ],
                [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
            );
            self::assertIsResource($process);
            $workers[] = [$process, $pipes];
        }

        foreach ($workers as [$process, $pipes]) {
            $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
            proc_close($process);
            self::assertSame("ok\n", $output);
        }

        $stats = $this->server->stats();
        self::assertSame(5, $stats['connections']);
        self::assertSame(2, $stats['maxConcurrent'], 'Never more connections than the 2 slots.');
        self::assertSame(5, $stats['logouts']);
    }

    public function testChangePasswordUsesANewConnectionAndTheNewPasswordAfterwards(): void
    {
        $client = $this->client('drop-idle');

        $client->changePassword('New-pass-2026');
        $client->executeRaw(new DomainCheck(['a.com'])); // the server then drops the connection
        usleep(200_000);
        $client->executeRaw(new DomainCheck(['b.com']));

        $logins = $this->server->stats()['logins'];
        self::assertSame(['secret123', 'New-pass-2026'], array_column($logins, 'pw'));
        self::assertSame(['New-pass-2026', null], array_column($logins, 'newPW'));
        self::assertSame('EPP password changed', $this->logins()[0]['message']);
    }

    public function testExplicitLoginStartsANewSession(): void
    {
        $client = $this->client('normal');
        $client->executeRaw(new DomainCheck(['a.com']));

        $response = $client->login();

        self::assertSame(1000, $response->resultCode);
        $stats = $this->server->stats();
        self::assertSame(2, $stats['connections']);
        self::assertSame(1, $stats['logouts']);
    }

    public function testTheLoginDeclaresOnlyTheServicesThatTheGreetingAnnounces(): void
    {
        $this->server = new SessionTestServer('normal', self::$certificates);
        $client       = EuridClient::overTls(
            tls:      new TlsOptions(
                '127.0.0.1',
                $this->server->port,
                readTimeout: 5,
                peerName:    'localhost',
                caFile:      self::$certificates->caFile,
            ),
            login:    'registrar',
            password: 'secret123',
            logger:   $this->logger,
        );

        $client->domainCheck(['example.eu']);
        $client->close();

        $login = $this->server->stats()['logins'][0];
        self::assertSame([RfcNamespaces::CONTACT, RfcNamespaces::DOMAIN], $login['objURIs']);
        self::assertSame([], $login['extURIs']);

        $warning = $this->logger->at(LogLevel::WARNING)[0];
        self::assertSame(
            'The EPP server does not announce services of the profile: not declared at login',
            $warning['message'],
        );
        self::assertIsArray($warning['context']['services']);
        self::assertContains(EuridNamespaces::NSGROUP, $warning['context']['services']);
        self::assertContains(EuridNamespaces::DOMAIN_EXT, $warning['context']['services']);
        self::assertContains(RfcNamespaces::SEC_DNS, $warning['context']['services']);
    }

    public function testConnectionSessionKeepsTheCreditOfTheLogin(): void
    {
        $this->server = new SessionTestServer('credit', self::$certificates);
        $client       = RegistroItClient::overTls(
            tls:      new TlsOptions(
                '127.0.0.1',
                $this->server->port,
                readTimeout: 5,
                peerName:    'localhost',
                caFile:      self::$certificates->caFile,
            ),
            login:    'registrar',
            password: 'secret123',
        );

        $before = $client->getCredit();
        $client->keepAlive();
        $after = $client->getCredit();

        self::assertNull($before);
        self::assertSame('48739.112', $after?->amount);
        $client->close();
    }

    private function client(
        string $scenario,
        string $password = 'secret123',
        int $keepAliveAfter = 240,
        ?ConcurrencyLimiterInterface $limiter = null,
        bool $startServer = true,
    ): EppClient {
        if ($startServer) {
            $this->server = new SessionTestServer($scenario, self::$certificates);
        }

        return EppClient::overTls(
            tls:               new TlsOptions(
                '127.0.0.1',
                $this->server->port,
                readTimeout: 5,
                peerName:    'localhost',
                caFile:      self::$certificates->caFile,
            ),
            login:             'registrar',
            password:          $password,
            connectionLimiter: $limiter,
            keepAliveAfter:    $keepAliveAfter,
            logger:            $this->logger,
        );
    }

    private function semaphore(int $slots, float $waitTimeout = 5.0): FileSemaphore
    {
        return FileSemaphore::forAccount(
            self::$certificates->directory,
            '127.0.0.1-' . $this->name(),
            'registrar',
            $slots,
            $waitTimeout,
        );
    }

    private function domain(): DomainCreateData
    {
        return new DomainCreateData('a.com', new Period(1), ['ns1.example.com'], 'jd1234', authInfo: 'Abc-1234');
    }

    /**
     * @return list<array{level: string, message: string, context: array<string, mixed>}>
     */
    private function logins(): array
    {
        return array_values(array_filter(
            $this->logger->at(LogLevel::INFO),
            static fn (array $r): bool => in_array($r['message'], ['EPP login', 'EPP password changed'], true),
        ));
    }
}
