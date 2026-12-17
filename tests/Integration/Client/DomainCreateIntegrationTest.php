<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client;

use Eppresso\Client\EppClient;
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\DomainCreate;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Model\Period;
use Eppresso\Response\Domain\DomainCreateResponse;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class DomainCreateIntegrationTest extends TestCase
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

    public function testDomainCreateReturnsTypedResponse(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../fixtures/xml/rfc/domain-create-response.xml');
        self::assertNotFalse($fixture);

        $mock   = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildClient($mock);

        $command = new DomainCreate(new DomainCreateData(
            name:        'example.com',
            period:      new Period(value: 1, unit: PeriodUnit::Year),
            nameservers: ['ns1.example.com', 'ns2.example.com'],
            registrant:  'jd1234',
            adminContact: 'sh8013',
            techContact:  'sh8013',
            authInfo:    '2fooBAR',
        ));

        $response = $client->execute($command);

        self::assertInstanceOf(DomainCreateResponse::class, $response);
        self::assertSame('example.com', $response->name);
        self::assertInstanceOf(\DateTimeImmutable::class, $response->crDate);
        self::assertInstanceOf(\DateTimeImmutable::class, $response->exDate);
        self::assertSame('1999-04-03', $response->crDate->format('Y-m-d'));
        self::assertSame('2001-04-03', $response->exDate->format('Y-m-d'));
    }
}
