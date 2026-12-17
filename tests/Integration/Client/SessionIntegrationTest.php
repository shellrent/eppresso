<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client;

use Eppresso\Client\EppClient;
use Eppresso\Exception\EppCommandException;
use Eppresso\Response\Session\GreetingResponse;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class SessionIntegrationTest extends TestCase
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

    public function testHelloReturnsGreetingResponse(): void
    {
        $client   = $this->makeClient([$this->fixture('greeting-response.xml')]);
        $greeting = $client->hello();

        self::assertInstanceOf(GreetingResponse::class, $greeting);
        self::assertSame('Example EPP server epp.example.com', $greeting->svID);
    }

    public function testLoginSucceeds(): void
    {
        // login auto-fires during execute; mock it + the subsequent command
        $client = $this->makeClient([
            $this->fixture('login-response-success.xml'),
        ]);
        $client->login();

        self::assertTrue($client->getSessionState()->loggedIn);
    }

    public function testLoginFailureThrowsEppCommandException(): void
    {
        $this->expectException(EppCommandException::class);
        $this->expectExceptionCode(2200);

        $client = $this->makeClient([$this->fixture('login-response-error.xml')]);
        $client->login();
    }

    public function testLogoutMarksSessionAsLoggedOut(): void
    {
        $client = $this->makeClient([
            $this->fixture('login-response-success.xml'),
            $this->fixture('logout-response.xml'),
        ]);

        $client->login();
        self::assertTrue($client->getSessionState()->loggedIn);

        $client->logout();
        self::assertFalse($client->getSessionState()->loggedIn);
    }

    public function testLogoutWhenNotLoggedInIsNoop(): void
    {
        // No HTTP calls should be made
        $client = $this->makeClient([]);
        $client->logout(); // must not throw
        self::assertFalse($client->getSessionState()->loggedIn);
    }
}
