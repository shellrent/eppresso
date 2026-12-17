<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client\It;

use Eppresso\Client\RegistroItClient;
use Eppresso\Response\It\ItLoginResponse;
use Eppresso\Session\FileSessionStore;
use Eppresso\Session\InMemorySessionStore;
use Eppresso\Session\SessionStoreInterface;
use Eppresso\Tests\Support\Log\ArrayLogger;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Log\LogLevel;

/**
 * Credit of the Registrar, Technical Guidelines v4.0 §7.1.3 and §6.7.1.
 */
final class ItCreditTest extends TestCase
{
    private ArrayLogger $logger;
    private string $directory;

    protected function setUp(): void
    {
        $this->logger    = new ArrayLogger();
        $this->directory = sys_get_temp_dir() . '/eppresso-credit-' . bin2hex(random_bytes(6));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/{,.}*', GLOB_BRACE) ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($this->directory);
    }

    private static function fixture(string $name): Response
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/' . $name);
        self::assertIsString($xml);

        return new Response(200, [], $xml);
    }

    private static function creditMessage(string $text, string $credit): Response
    {
        return new Response(200, [], <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <epp xmlns="urn:ietf:params:xml:ns:epp-1.0" xmlns:extepp="http://www.nic.it/ITNIC-EPP/extepp-2.0">
              <response>
                <result code="1301"><msg>Command completed successfully; ack to dequeue</msg></result>
                <msgQ id="77" count="1"><qDate>2026-12-16T09:00:00+01:00</qDate><msg>{$text}</msg></msgQ>
                <extension>
                  <extepp:creditMsgData><extepp:credit>{$credit}</extepp:credit></extepp:creditMsgData>
                </extension>
                <trID><svTRID>sv-poll</svTRID></trID>
              </response>
            </epp>
            XML);
    }

    /**
     * @param list<Response>                                                 $responses
     * @param array<int, array{request: RequestInterface, response: mixed}> $history
     */
    private function client(SessionStoreInterface $store, array $responses, array &$history = []): RegistroItClient
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($history));

        return new RegistroItClient(
            baseUrl:      'https://epp.nic.it',
            login:        'test-registrar',
            password:     'secret123',
            sessionStore: $store,
            httpClient:   new Client(['handler' => $stack, 'http_errors' => false]),
            logger:       $this->logger,
        );
    }

    /**
     * @param array<int, array{request: RequestInterface, response: mixed}> $history
     * @return list<string>
     */
    private static function commands(array $history): array
    {
        return array_values(array_map(static function (array $entry): string {
            preg_match('~<(login|logout|check|poll)\b~', (string) $entry['request']->getBody(), $m);

            return $m[1] ?? 'other';
        }, $history));
    }

    public function testLoginResponseCarriesTheCredit(): void
    {
        $client   = $this->client(new InMemorySessionStore(), [self::fixture('it/login-credit-response.xml')]);
        $response = $client->login();

        self::assertInstanceOf(ItLoginResponse::class, $response);
        self::assertSame('48739.112', $response->creditAmount);
        self::assertSame('48739.112', $response->credit());
    }

    public function testLoginWithoutChargingHasNoCredit(): void
    {
        $client = $this->client(new InMemorySessionStore(), [self::fixture('it/login-response.xml')]);

        self::assertNull($client->login()->credit());
        self::assertNull($client->getCredit());
    }

    public function testEveryProcessSharingTheStoreReadsTheCreditWithoutLoggingIn(): void
    {
        $store = FileSessionStore::forEndpoint($this->directory, 'https://epp.nic.it', 'test-registrar');
        $first = $this->client($store, [
            self::fixture('it/login-credit-response.xml'),
            self::fixture('rfc/domain-check-response.xml'),
        ]);
        $before = time();
        $first->domainCheck(['esempio.it']);

        $history = [];
        $second  = $this->client($store, [], $history);
        $credit  = $second->getCredit();

        self::assertNotNull($credit);
        self::assertSame('48739.112', $credit->amount);
        self::assertGreaterThanOrEqual($before, $credit->at->getTimestamp());
        self::assertSame([], $history, 'No login to read the credit.');
    }

    public function testALoginWithoutCreditKeepsTheLastKnownOne(): void
    {
        $store  = new InMemorySessionStore();
        $client = $this->client($store, [
            self::fixture('it/login-credit-response.xml'),
            self::fixture('rfc/logout-response.xml'),
            self::fixture('it/login-response.xml'),
        ]);

        $client->login();
        $client->login();

        self::assertSame('48739.112', $client->getCredit()?->amount);
        self::assertSame(2, $store->load()->generation);
    }

    public function testCreditMessagesUpdateTheCreditAndLogTheLowOnesAsWarnings(): void
    {
        $client = $this->client(new InMemorySessionStore(), [
            self::fixture('it/login-credit-response.xml'),
            self::creditMessage('The Registrar is in low credit', '95.50'),
            self::creditMessage('Normal balance: all operations are allowed', '1500.00'),
        ]);

        $client->poll();
        $low = $client->getCredit();
        $client->poll();
        $normal = $client->getCredit();

        self::assertSame('95.50', $low?->amount);
        self::assertSame('1500.00', $normal?->amount);

        $warnings = $this->logger->at(LogLevel::WARNING);
        self::assertCount(1, $warnings);
        self::assertSame('EPP credit', $warnings[0]['message']);
        self::assertSame('95.50', $warnings[0]['context']['credit']);
        self::assertSame('The Registrar is in low credit', $warnings[0]['context']['event']);
        self::assertContains(
            'Normal balance: all operations are allowed',
            array_map(static fn (array $r) => $r['context']['event'] ?? null, $this->logger->at(LogLevel::INFO)),
        );
    }

    public function testRefreshClosesTheOpenSessionBeforeLoggingIn(): void
    {
        $history = [];
        $store   = new InMemorySessionStore();
        $client  = $this->client($store, [
            self::fixture('it/login-response.xml'),
            self::fixture('rfc/domain-check-response.xml'),
            self::fixture('rfc/logout-response.xml'),
            self::fixture('it/login-credit-response.xml'),
        ], $history);

        $client->domainCheck(['esempio.it']);
        $credit = $client->getCredit(refresh: true);

        self::assertSame('48739.112', $credit?->amount);
        self::assertSame(['login', 'check', 'logout', 'login'], self::commands($history));
        self::assertTrue($store->load()->loggedIn);
        self::assertSame(2, $store->load()->generation);
    }

    public function testRefreshWithoutAnOpenSessionOnlyLogsIn(): void
    {
        $history = [];
        $client  = $this->client(
            new InMemorySessionStore(),
            [self::fixture('it/login-credit-response.xml')],
            $history,
        );

        self::assertSame('48739.112', $client->getCredit(refresh: true)?->amount);
        self::assertSame(['login'], self::commands($history));
    }
}
