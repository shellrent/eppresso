<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client\ItCom;

use Eppresso\Client\ItComClient;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCheckData;
use Eppresso\Enum\FeeCommandName;
use Eppresso\Model\Fee\FeeCheckCommand;
use Eppresso\Model\Period;
use Eppresso\Response\ItCom\ItComDomainCheckResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class ItComClientIntegrationTest extends TestCase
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

    public function testLoginDeclaresItComExtensionUrisAndDomainCheckReturnsTypedResponse(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../../fixtures/xml/it-com/domain-check-fee-response.xml');
        self::assertNotFalse($fixture);

        /** @var list<array{request: RequestInterface, response: ResponseInterface}> $history */
        $history = [];
        $mock    = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));

        $client = new ItComClient(
            baseUrl:        'https://ote-epp.it.com',
            login:          'test-registrar',
            password:       'secret123',
            sessionTimeout: 3600,
            httpClient:     new Client(['handler' => $stack, 'http_errors' => false]),
        );

        $response = $client->domainCheck(new ItComDomainCheckData(
            names: ['premium.it.com'],
            feeCommands: [new FeeCheckCommand(FeeCommandName::Create, new Period(1))],
        ));

        self::assertInstanceOf(ItComDomainCheckResponse::class, $response);
        self::assertSame('test-epp3.it.com', $response->fee?->results[0]->objectId);

        self::assertCount(2, $history);
        $loginXml = (string) $history[0]['request']->getBody();
        self::assertStringContainsString(RfcNamespaces::FEE, $loginXml);
        self::assertStringContainsString(RfcNamespaces::SEC_DNS, $loginXml);
        self::assertStringContainsString(RfcNamespaces::RGP, $loginXml);
    }
}
