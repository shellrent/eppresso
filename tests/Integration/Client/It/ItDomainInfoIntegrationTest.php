<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client\It;

use Eppresso\Client\RegistroItClient;
use Eppresso\Enum\It\ItOwnStatus;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * RegistroItClient::domainInfo(), Technical Guidelines v4.0 §4.2.2.
 */
final class ItDomainInfoIntegrationTest extends TestCase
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
     * @param array<int, array{request: RequestInterface, response: mixed}> $history
     */
    private static function client(string $fixture, array &$history): RegistroItClient
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/it/' . $fixture);
        self::assertIsString($xml);

        $stack = HandlerStack::create(new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $xml),
        ]));
        $stack->push(Middleware::history($history));

        return new RegistroItClient(
            baseUrl:    'https://epp.nic.it',
            login:      'test-registrar',
            password:   'secret123',
            httpClient: new Client(['handler' => $stack, 'http_errors' => false]),
        );
    }

    public function testDomainInfoReturnsTheCompleteStatus(): void
    {
        $history = [];
        $domain  = self::client('domain-info-dnshold-response.xml', $history)->domainInfo('esempio.it')->domain;

        self::assertSame('inactive/dnsHold', $domain->status->compound());
        self::assertTrue($domain->status->has(ItOwnStatus::DnsHold));
        self::assertCount(4, $domain->nsToValidate);

        $request = (string) $history[1]['request']->getBody();
        self::assertStringNotContainsString('infContacts', $request);
    }

    public function testDomainInfoWithRegistrantSendsInfContactsAndReturnsTheRegistrant(): void
    {
        $history  = [];
        $response = self::client('domain-info-infcontacts-response.xml', $history)
            ->domainInfo('esempio.it', '22fooBAR', withRegistrant: true);

        $request = (string) $history[1]['request']->getBody();
        self::assertStringContainsString('<extdom:infContacts', $request);
        self::assertStringContainsString('op="registrant"', $request);
        self::assertStringContainsString('<domain:pw>22fooBAR</domain:pw>', $request);

        self::assertSame('RSSMRA64C14G702Q', $response->domain->registrantContact?->registrant?->regCode);
    }

    public function testDomainInfoWithRegistrantWithoutAuthInfoIsRejectedBeforeSending(): void
    {
        $history = [];
        $client  = self::client('domain-info-infcontacts-response.xml', $history);

        try {
            $client->domainInfo('esempio.it', withRegistrant: true);
            self::fail('Expected InvalidArgumentException');
        } catch (\InvalidArgumentException) {
            self::assertSame([], $history);
        }
    }
}
