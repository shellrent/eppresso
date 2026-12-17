<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client;

use Eppresso\Client\EppClient;
use Eppresso\Command\Host\Dto\HostCreateData;
use Eppresso\Command\Host\HostCreate;
use Eppresso\Enum\HostAddressType;
use Eppresso\Model\HostAddress;
use Eppresso\Response\Host\HostCreateResponse;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class HostCreateIntegrationTest extends TestCase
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

    public function testHostCreateReturnsTypedResponse(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../fixtures/xml/rfc/host-create-response.xml');
        self::assertNotFalse($fixture);

        $mock   = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildClient($mock);

        $command = new HostCreate(new HostCreateData(
            name:      'ns1.example.com',
            addresses: [
                new HostAddress(address: '192.0.2.1', type: HostAddressType::V4),
                new HostAddress(address: '1080:0:0:0:8:800:200C:417A', type: HostAddressType::V6),
            ],
        ));

        $response = $client->execute($command);

        self::assertInstanceOf(HostCreateResponse::class, $response);
        self::assertSame('ns1.example.com', $response->name);
        self::assertInstanceOf(\DateTimeImmutable::class, $response->crDate);
        self::assertSame('1999-04-03', $response->crDate->format('Y-m-d'));
    }
}
