<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client;

use Eppresso\Client\RegistroItClient;
use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Concurrency\ConcurrencyLease;
use Eppresso\Concurrency\ConcurrencyLimiterInterface;
use Eppresso\Exception\EppConcurrencyException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\ItReasonCodeException;
use Eppresso\Session\FileSessionStore;
use Eppresso\Session\SessionState;
use Eppresso\Session\SessionStoreInterface;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Session handling of Registro.it over HTTP: the server, not the local timer, decides
 * whether the session is open.
 */
final class SessionRecoveryTest extends TestCase
{
    private const string URL = 'https://epp.test.example';

    private string $statePath;

    protected function setUp(): void
    {
        $this->statePath = sys_get_temp_dir() . '/eppresso-session-' . bin2hex(random_bytes(6)) . '.json';
    }

    protected function tearDown(): void
    {
        @unlink($this->statePath);
        @unlink($this->statePath . '.lock');
    }

    public function testServerSideExpiryLogsInAgainAndResendsTheCommandOnce(): void
    {
        $history = [];
        $client  = $this->client([
            self::login('A'),
            self::eppResult(1000),
            self::sessionNotOpen(),
            self::login('B'),
            self::eppResult(1000),
        ], $history);

        $client->execute(self::command());
        $parser = $client->execute(self::command());

        self::assertSame(1000, $parser->getResultCode());
        self::assertSame(['login', 'check', 'check', 'login', 'check'], self::commands($history));
        self::assertSame(['', 'JSESSIONID=A', 'JSESSIONID=A', '', 'JSESSIONID=B'], self::cookies($history));
        self::assertSame(2, $client->getSessionState()->generation);
    }

    public function testCommandIsResentOnlyOnce(): void
    {
        $history = [];
        $client  = $this->client([
            self::login('A'),
            self::sessionNotOpen(),
            self::login('B'),
            self::sessionNotOpen(),
        ], $history);

        try {
            $client->execute(self::command());
            self::fail('ItReasonCodeException expected.');
        } catch (ItReasonCodeException $e) {
            self::assertSame(4015, $e->reasonCode);
        }

        self::assertSame(['login', 'check', 'login', 'check'], self::commands($history));
        self::assertFalse($client->getSessionState()->loggedIn);
    }

    public function testLoginNeverSendsTheCookieOfAnotherSession(): void
    {
        // A session idle for longer than the timeout, whose cookie may still be open on the server.
        $store = new FileSessionStore($this->statePath);
        $store->save(new SessionState(true, 7, time() - 600, self::cookieArray('OLD')));

        $history = [];
        $client  = $this->client([self::login('NEW'), self::eppResult(1000)], $history, $store);
        $client->execute(self::command());

        self::assertSame(['login', 'check'], self::commands($history));
        self::assertSame(['', 'JSESSIONID=NEW'], self::cookies($history));
        self::assertSame(8, $store->load()->generation);
    }

    public function testSecondInstanceReusesTheSessionOpenedByAnotherOneMeanwhile(): void
    {
        $store = new FileSessionStore($this->statePath);

        $secondHistory = [];
        $second        = $this->client(
            [self::sessionNotOpen(), self::login('B'), self::eppResult(1000)],
            $secondHistory,
            $store,
        );

        $firstHistory = [];
        $first        = $this->client([
            self::login('A'),
            self::eppResult(1000),
            // While this request is in flight, the server ends session A and the second
            // instance logs in again (session B); then this request fails as well.
            static function () use ($second): ResponseInterface {
                $second->execute(self::command());

                return self::sessionNotOpen();
            },
            self::eppResult(1000),
        ], $firstHistory, $store);

        $first->execute(self::command());
        $first->execute(self::command());

        self::assertSame(['login', 'check', 'check', 'check'], self::commands($firstHistory));
        self::assertSame(['', 'JSESSIONID=A', 'JSESSIONID=A', 'JSESSIONID=B'], self::cookies($firstHistory));
        self::assertSame(['check', 'login', 'check'], self::commands($secondHistory));
        self::assertSame(2, $store->load()->generation);
        self::assertSame('B', $store->load()->cookies[0]['Value'] ?? null);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidStateFiles(): iterable
    {
        yield 'empty' => [''];
        yield 'not JSON' => ['{"loggedIn": tr'];
        yield 'wrong types' => ['{"loggedIn": "yes", "generation": 1, "lastActivity": null, "cookies": []}'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidStateFiles')]
    public function testInvalidStateFileIsTreatedAsClosedSession(string $content): void
    {
        file_put_contents($this->statePath, $content);
        $store = new FileSessionStore($this->statePath);

        $history = [];
        $this->client([self::login('A'), self::eppResult(1000)], $history, $store)->execute(self::command());

        self::assertSame(['login', 'check'], self::commands($history));
        self::assertTrue($store->load()->loggedIn);
    }

    public function testNetworkErrorDuringLoginLeavesTheSessionClosed(): void
    {
        $store   = new FileSessionStore($this->statePath);
        $history = [];
        $client  = $this->client([
            static fn (RequestInterface $request) => new ConnectException('Connection refused', $request),
            self::login('A'),
            self::eppResult(1000),
        ], $history, $store);

        try {
            $client->execute(self::command());
            self::fail('EppConnectionException expected.');
        } catch (EppConnectionException) {
            self::assertFalse($store->load()->loggedIn);
        }

        $client->execute(self::command());

        self::assertSame(['login', 'login', 'check'], self::commands($history));
    }

    public function testOnlySuccessfulCommandsRecordActivity(): void
    {
        $store = new FileSessionStore($this->statePath);
        $store->save(new SessionState(true, 1, time() - 100, self::cookieArray('A')));

        $history = [];
        $client  = $this->client([self::eppResult(2303)], $history, $store);

        try {
            $client->execute(self::command());
            self::fail('ItReasonCodeException expected.');
        } catch (\Eppresso\Exception\EppCommandException) {
            self::assertSame(time() - 100, $store->load()->lastActivity);
        }
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function sessionClosingCodes(): iterable
    {
        yield '2500 command failed, server ending session' => [2500];
        yield '2502 session limit exceeded' => [2502];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('sessionClosingCodes')]
    public function testSessionClosingCodeClosesTheStoredSession(int $code): void
    {
        $history = [];
        $client  = $this->client(
            [self::login('A'), self::eppResult($code), self::login('B'), self::eppResult(1000)],
            $history,
        );

        try {
            $client->execute(self::command());
            self::fail('EppCommandException expected.');
        } catch (\Eppresso\Exception\EppCommandException $e) {
            self::assertSame($code, $e->resultCode);
            self::assertFalse($client->getSessionState()->loggedIn);
        }

        $client->execute(self::command());

        self::assertSame(['login', 'check', 'login', 'check'], self::commands($history));
    }

    public function testCookiesWorkWithAnyPsr18Client(): void
    {
        $psr18 = new class ([self::login('A'), self::eppResult(1000)]) implements ClientInterface {
            /** @var list<RequestInterface> */
            public array $requests = [];

            /**
             * @param list<ResponseInterface> $responses
             */
            public function __construct(private array $responses)
            {
            }

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->requests[] = $request;

                return array_shift($this->responses) ?? throw new \LogicException('No response queued.');
            }
        };

        $client = new RegistroItClient(
            baseUrl:    self::URL,
            login:      'registrar',
            password:   'secret123',
            httpClient: $psr18,
        );
        $client->execute(self::command());

        self::assertSame('', $psr18->requests[0]->getHeaderLine('Cookie'));
        self::assertSame('JSESSIONID=A', $psr18->requests[1]->getHeaderLine('Cookie'));
    }

    public function testLogoutClosesTheSharedSession(): void
    {
        $store = new FileSessionStore($this->statePath);

        $history = [];
        $client  = $this->client([self::login('A'), self::eppResult(1000), self::eppResult(1500)], $history, $store);
        $client->execute(self::command());
        $client->logout();

        self::assertSame(['', 'JSESSIONID=A', 'JSESSIONID=A'], self::cookies($history));
        self::assertFalse($store->load()->loggedIn);
        self::assertSame([], $store->load()->cookies);
    }

    public function testKeepAliveSendsHelloOnTheSession(): void
    {
        $greeting = file_get_contents(__DIR__ . '/../../fixtures/xml/rfc/greeting-response.xml');
        self::assertIsString($greeting);

        $history = [];
        $client  = $this->client([self::login('A'), new Response(200, [], $greeting)], $history);
        $client->keepAlive();

        self::assertSame(['login', 'hello'], self::commands($history));
        self::assertSame('JSESSIONID=A', $history[1]['request']->getHeaderLine('Cookie'));
    }

    public function testConcurrencyLimiterWrapsEveryRequestAndClosesTheConnection(): void
    {
        $limiter = new class implements ConcurrencyLimiterInterface {
            public int $runs = 0;

            public function run(\Closure $operation): mixed
            {
                $this->runs++;

                return $operation();
            }

            public function acquire(): ConcurrencyLease
            {
                return new ConcurrencyLease(static function (): void {
                });
            }
        };

        $history = [];
        $client  = $this->client([self::login('A'), self::eppResult(1000)], $history, limiter: $limiter);
        $client->execute(self::command());

        self::assertSame(2, $limiter->runs);
        self::assertSame(['close', 'close'], array_map(
            static fn (array $entry): string => $entry['request']->getHeaderLine('Connection'),
            $history,
        ));
    }

    public function testWithoutLimiterConnectionsAreKeptAlive(): void
    {
        $history = [];
        $this->client([self::login('A'), self::eppResult(1000)], $history)->execute(self::command());

        self::assertSame('', $history[1]['request']->getHeaderLine('Connection'));
    }

    public function testNoFreeSlotThrowsWithoutSendingTheRequest(): void
    {
        $limiter = new class implements ConcurrencyLimiterInterface {
            public function run(\Closure $operation): mixed
            {
                throw new EppConcurrencyException('No EPP connection slot free after 0.0 s (1 slots).');
            }

            public function acquire(): ConcurrencyLease
            {
                throw new EppConcurrencyException('No EPP connection slot free after 0.0 s (1 slots).');
            }
        };

        $history = [];
        $client  = $this->client([self::login('A')], $history, limiter: $limiter);

        try {
            $client->execute(self::command());
            self::fail('EppConcurrencyException expected.');
        } catch (EppConcurrencyException) {
            self::assertSame([], $history);
            self::assertFalse($client->getSessionState()->loggedIn);
        }
    }

    /**
     * @param list<ResponseInterface|\Closure> $responses
     * @param array<int, array{request: RequestInterface, response: ?ResponseInterface}> $history
     */
    private function client(
        array $responses,
        array &$history,
        ?SessionStoreInterface $store = null,
        ?ConcurrencyLimiterInterface $limiter = null,
    ): RegistroItClient {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($history));

        return new RegistroItClient(
            baseUrl:      self::URL,
            login:        'registrar',
            password:     'secret123',
            sessionStore: $store,
            httpClient:   new Client(['handler' => $stack]),
            concurrencyLimiter: $limiter,
        );
    }

    private static function command(): DomainCheck
    {
        return new DomainCheck(['esempio.it']);
    }

    private static function login(string $sessionId): Response
    {
        $cookie = 'JSESSIONID=' . $sessionId . '; Path=/; Secure; HttpOnly';

        return new Response(200, ['Set-Cookie' => $cookie], self::xml(1000));
    }

    private static function eppResult(int $code, ?int $reasonCode = null): Response
    {
        return new Response(200, [], self::xml($code, $reasonCode));
    }

    private static function sessionNotOpen(): Response
    {
        return self::eppResult(2002, 4015);
    }

    private static function xml(int $code, ?int $reasonCode = null): string
    {
        $extValue = $reasonCode === null ? '' : '<extValue><value><extepp:reasonCode '
            . 'xmlns:extepp="http://www.nic.it/ITNIC-EPP/extepp-2.0">' . $reasonCode
            . '</extepp:reasonCode></value><reason>reason</reason></extValue>';

        return '<?xml version="1.0" encoding="UTF-8"?><epp xmlns="urn:ietf:params:xml:ns:epp-1.0"><response>'
            . '<result code="' . $code . '"><msg>message</msg>' . $extValue . '</result>'
            . '<trID><clTRID>cl</clTRID><svTRID>sv</svTRID></trID></response></epp>';
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function cookieArray(string $sessionId): array
    {
        $jar = new CookieJar(false, [['Name' => 'JSESSIONID', 'Value' => $sessionId, 'Domain' => 'epp.test.example']]);

        return array_values(array_map(static fn ($cookie) => $cookie->toArray(), iterator_to_array($jar)));
    }

    /**
     * @param array<int, array{request: RequestInterface, response: ?ResponseInterface}> $history
     * @return list<string>
     */
    private static function commands(array $history): array
    {
        return array_values(array_map(static function (array $entry): string {
            $body = (string) $entry['request']->getBody();

            return match (true) {
                str_contains($body, '<login>')  => 'login',
                str_contains($body, '<hello')   => 'hello',
                str_contains($body, '<logout')  => 'logout',
                default                         => 'check',
            };
        }, $history));
    }

    /**
     * @param array<int, array{request: RequestInterface, response: ?ResponseInterface}> $history
     * @return list<string>
     */
    private static function cookies(array $history): array
    {
        return array_values(array_map(
            static fn (array $entry): string => $entry['request']->getHeaderLine('Cookie'),
            $history,
        ));
    }
}
