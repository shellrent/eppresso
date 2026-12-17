<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client\It;

use Eppresso\Client\RegistroItClient;
use Eppresso\Model\It\Poll\ItSimpleMessage;
use Eppresso\Model\It\Poll\ItTransferMessage;
use Eppresso\Response\It\ItPollResponse;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * RegistroItClient::poll() and processPollQueue(), Technical Guidelines v4.0 §4.3.
 */
final class ItPollQueueTest extends TestCase
{
    private const string LOGIN_SUCCESS_XML = <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <epp xmlns="urn:ietf:params:xml:ns:epp-1.0">
          <response>
            <result code="1000"><msg>Command completed successfully</msg></result>
            <trID><clTRID>login-001</clTRID><svTRID>srv-login-001</svTRID></trID>
          </response>
        </epp>
        XML;

    /**
     * @param list<string>                                                   $fixtures After the login.
     * @param array<int, array{request: RequestInterface, response: mixed}> $history
     */
    private static function client(array $fixtures, array &$history): RegistroItClient
    {
        $responses = [new Response(200, [], self::LOGIN_SUCCESS_XML)];
        foreach ($fixtures as $fixture) {
            $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/' . $fixture);
            self::assertIsString($xml);
            $responses[] = new Response(200, [], $xml);
        }

        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($history));

        return new RegistroItClient(
            baseUrl:    'https://epp.nic.it',
            login:      'test-registrar',
            password:   'secret123',
            httpClient: new Client(['handler' => $stack, 'http_errors' => false]),
        );
    }

    /**
     * @param array<int, array{request: RequestInterface, response: mixed}> $history
     * @return list<string> The poll requests after the login, as "req" or "ack <msgID>".
     */
    private static function polls(array $history): array
    {
        $polls = [];
        foreach (array_slice($history, 1) as $entry) {
            $body = (string) $entry['request']->getBody();
            if (preg_match('/<poll op="ack" msgID="([^"]+)"/', $body, $m) === 1) {
                $polls[] = 'ack ' . $m[1];
            } else {
                self::assertStringContainsString('<poll op="req"', $body);
                $polls[] = 'req';
            }
        }

        return $polls;
    }

    public function testPollReturnsTheTypedMessage(): void
    {
        $history  = [];
        $response = self::client(['it/poll-domain-deleted-response.xml'], $history)->poll();

        self::assertInstanceOf(ItSimpleMessage::class, $response->message);
        self::assertSame(['esempio.it'], $response->message->names);
    }

    public function testProcessPollQueueAcknowledgesEachMessageAfterTheHandler(): void
    {
        $history = [];
        $client  = self::client([
            'it/poll-domain-deleted-response.xml',  // msgID 24
            'rfc/poll-ack-response.xml',
            'it/poll-transfer-requested-response.xml', // msgID 33
            'rfc/poll-ack-response.xml',
            'rfc/poll-req-response-empty.xml',
        ], $history);

        $seen      = [];
        $processed = $client->processPollQueue(static function (ItPollResponse $r) use (&$seen): void {
            $seen[] = $r->message !== null ? $r->message::class : null;
        });

        self::assertSame(2, $processed);
        self::assertSame([ItSimpleMessage::class, ItTransferMessage::class], $seen);
        self::assertSame(['req', 'ack 24', 'req', 'ack 33', 'req'], self::polls($history));
    }

    public function testProcessPollQueueStopsAtTheLimit(): void
    {
        $history = [];
        $client  = self::client(['it/poll-domain-deleted-response.xml', 'rfc/poll-ack-response.xml'], $history);

        self::assertSame(1, $client->processPollQueue(static function (ItPollResponse $r): void {
        }, limit: 1));
        self::assertSame(['req', 'ack 24'], self::polls($history));
    }

    public function testAMessageIsNotAcknowledgedWhenTheHandlerThrows(): void
    {
        $history = [];
        $client  = self::client(['it/poll-domain-deleted-response.xml'], $history);

        try {
            $client->processPollQueue(static function (ItPollResponse $r): void {
                throw new \RuntimeException('handler failed');
            });
            self::fail('Expected the handler exception');
        } catch (\RuntimeException $e) {
            self::assertSame('handler failed', $e->getMessage());
        }

        self::assertSame(['req'], self::polls($history));
    }

    public function testEmptyQueue(): void
    {
        $history = [];
        $client  = self::client(['rfc/poll-req-response-empty.xml'], $history);

        self::assertSame(0, $client->processPollQueue(static function (ItPollResponse $r): void {
            self::fail('No message expected');
        }));
        self::assertSame(['req'], self::polls($history));
    }

    public function testLimitMustBePositive(): void
    {
        $history = [];

        $this->expectException(\InvalidArgumentException::class);
        self::client([], $history)->processPollQueue(static function (ItPollResponse $r): void {
        }, limit: 0);
    }
}
