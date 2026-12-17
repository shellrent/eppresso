<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client;

use Eppresso\Client\EppClient;
use Eppresso\Enum\PollOp;
use Eppresso\Response\Session\PollResponse;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class PollIntegrationTest extends TestCase
{
    private static string $fixtureDir;

    public static function setUpBeforeClass(): void
    {
        self::$fixtureDir = __DIR__ . '/../../fixtures/xml/rfc';
    }

    /** @param list<Response> $responses */
    private function makeClient(array $responses): EppClient
    {
        $mock         = new MockHandler($responses);
        $handlerStack = HandlerStack::create($mock);
        $httpClient   = new Client(['handler' => $handlerStack, 'http_errors' => false]);

        return new EppClient(
            baseUrl:    'https://epp.example.com',
            login:      'ClientX',
            password:   'foo-BAR2',
            httpClient: $httpClient,
        );
    }

    private function fixture(string $name): Response
    {
        $body = file_get_contents(self::$fixtureDir . '/' . $name);
        self::assertNotFalse($body, 'Fixture file must be readable: ' . $name);
        return new Response(200, [], $body);
    }

    public function testPollReqEmptyQueue(): void
    {
        $client = $this->makeClient([
            $this->fixture('login-response-success.xml'),
            $this->fixture('poll-req-response-empty.xml'),
        ]);

        $response = $client->poll(PollOp::Req);

        self::assertInstanceOf(PollResponse::class, $response);
        self::assertSame(1300, $response->resultCode);
        self::assertSame(0, $response->msgCount);
        self::assertNull($response->msgID);
    }

    public function testPollReqWithMessage(): void
    {
        $client = $this->makeClient([
            $this->fixture('login-response-success.xml'),
            $this->fixture('poll-req-response-message.xml'),
        ]);

        $response = $client->poll(PollOp::Req);

        self::assertSame(1301, $response->resultCode);
        self::assertSame(5, $response->msgCount);
        self::assertSame('12345', $response->msgID);
        self::assertSame('Transfer requested.', $response->msgText);
        self::assertNotNull($response->msgData);
    }

    public function testPollAck(): void
    {
        $client = $this->makeClient([
            $this->fixture('login-response-success.xml'),
            $this->fixture('poll-ack-response.xml'),
        ]);

        $response = $client->poll(PollOp::Ack, '12345');

        self::assertSame(1000, $response->resultCode);
        self::assertSame(4, $response->msgCount);
    }
}
