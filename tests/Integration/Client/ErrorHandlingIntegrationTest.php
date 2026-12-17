<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client;

use Eppresso\Client\EppClient;
use Eppresso\Command\Domain\DomainInfo;
use Eppresso\Exception\EppCommandException;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class ErrorHandlingIntegrationTest extends TestCase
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

    private function buildClient(MockHandler $mock): EppClient
    {
        $stack  = HandlerStack::create($mock);
        $guzzle = new Client(['handler' => $stack, 'http_errors' => false]);

        return new EppClient(
            baseUrl:        'https://epp.test.example',
            login:          'test-registrar',
            password:       'secret123',
            sessionTimeout: 3600,
            httpClient:     $guzzle,
        );
    }

    public function testEppErrorThrowsEppCommandException(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../fixtures/xml/rfc/epp-error-response.xml');
        self::assertNotFalse($fixture);

        $mock = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildClient($mock);

        $this->expectException(EppCommandException::class);
        $this->expectExceptionCode(2303);

        $client->execute(new DomainInfo('example.com'));
    }

    public function testEppErrorExceptionContainsDetails(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../fixtures/xml/rfc/epp-error-response.xml');
        self::assertNotFalse($fixture);

        $mock = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildClient($mock);

        try {
            $client->execute(new DomainInfo('example.com'));
            self::fail('Expected EppCommandException was not thrown.');
        } catch (EppCommandException $e) {
            self::assertSame(2303, $e->resultCode);
            self::assertSame('Object does not exist', $e->resultMsg);
            self::assertNotEmpty($e->reason);
            self::assertSame('ABC-12345', $e->clTRID);
        }
    }
}
