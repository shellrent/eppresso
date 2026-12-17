<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client\Eurid;

use Eppresso\Client\EuridClient;
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainCreateData;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Model\Period;
use Eppresso\Response\Domain\DomainCreateResponse;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class EuridDomainCreateIntegrationTest extends TestCase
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
     * @param array<array{request: \GuzzleHttp\Psr7\Request, response: \GuzzleHttp\Psr7\Response}> $history
     */
    private function buildEuridClient(MockHandler $mock, array &$history): EuridClient
    {
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));
        $guzzle = new Client(['handler' => $stack, 'http_errors' => false]);

        return new EuridClient(
            baseUrl:        'https://epp.eurid.eu',
            login:          'test-registrar',
            password:       'secret123',
            sessionTimeout: 3600,
            httpClient:     $guzzle,
        );
    }

    private function makeBaseData(?string $billing = 'c1111111'): DomainCreateData
    {
        return new DomainCreateData(
            name:           'example.eu',
            period:         new Period(value: 1, unit: PeriodUnit::Year),
            nameservers:    [],
            registrant:     'c4382948',
            techContact:    'c9876543',
            billingContact: $billing,
        );
    }

    public function testDomainCreateReturnsTypedResponse(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../../fixtures/xml/eurid/domain-create-response.xml');
        self::assertNotFalse($fixture);

        $history = [];
        $mock    = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildEuridClient($mock, $history);

        $response = $client->domainCreate(new EuridDomainCreateData(base: $this->makeBaseData()));

        self::assertInstanceOf(DomainCreateResponse::class, $response);
        self::assertSame('example.eu', $response->name);
    }

    public function testDomainCreateXmlContainsBillingContact(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../../fixtures/xml/eurid/domain-create-response.xml');
        self::assertNotFalse($fixture);

        $history = [];
        $mock    = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildEuridClient($mock, $history);

        $client->domainCreate(new EuridDomainCreateData(base: $this->makeBaseData()));

        self::assertCount(2, $history);
        $requestBody = (string) $history[1]['request']->getBody();

        self::assertStringContainsString('domain:create', $requestBody);
        self::assertStringContainsString('type="billing"', $requestBody);
        self::assertStringContainsString('c1111111', $requestBody);
    }

    public function testDomainCreateWithExtensionDataHasDomainExtBlock(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../../fixtures/xml/eurid/domain-create-response.xml');
        self::assertNotFalse($fixture);

        $history = [];
        $mock    = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildEuridClient($mock, $history);

        $client->domainCreate(new EuridDomainCreateData(
            base:           $this->makeBaseData(),
            onsiteContacts: ['c2222222'],
            nsgroups:       ['my-nsgroup'],
        ));

        $requestBody = (string) $history[1]['request']->getBody();
        self::assertStringContainsString('domain-ext:create', $requestBody);
        self::assertStringContainsString('c2222222', $requestBody);
        self::assertStringContainsString('my-nsgroup', $requestBody);
    }

    public function testDomainCreateWithoutBillingContactThrows(): void
    {
        $history = [];
        $mock    = new MockHandler([new Response(200, [], self::LOGIN_SUCCESS_XML)]);
        $client  = $this->buildEuridClient($mock, $history);

        $this->expectException(\InvalidArgumentException::class);

        $client->domainCreate(new EuridDomainCreateData(base: $this->makeBaseData(billing: null)));
    }
}
