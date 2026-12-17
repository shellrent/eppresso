<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client\It;

use Eppresso\Client\RegistroItClient;
use Eppresso\Command\Domain\Dto\It\ItDomainUpdateData;
use Eppresso\Model\SecDns\SecDnsUpdateData;
use Eppresso\Xml\Namespace\ItNamespaces;
use Eppresso\Xml\Namespace\RfcNamespaces;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * RegistroItClient with and without the DNSSEC accreditation, Technical Guidelines v4.0 §5.4.
 */
final class ItDnssecIntegrationTest extends TestCase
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
    private static function client(bool $dnssecAccredited, string $fixture, array &$history): RegistroItClient
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/' . $fixture);
        self::assertIsString($xml);

        $stack = HandlerStack::create(new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $xml),
        ]));
        $stack->push(Middleware::history($history));

        return new RegistroItClient(
            baseUrl:          'https://epp.nic.it',
            login:            'test-registrar',
            password:         'secret123',
            httpClient:       new Client(['handler' => $stack, 'http_errors' => false]),
            dnssecAccredited: $dnssecAccredited,
        );
    }

    public function testAccreditedLoginDeclaresBothNamespacesAndSendsDsRecords(): void
    {
        $history = [];
        $client  = self::client(true, 'it/domain-update-pendingupdate-response.xml', $history);

        $response = $client->domainUpdate(
            ItDomainUpdateData::dsRecords('esempio.it', new SecDnsUpdateData(removeAll: true)),
        );

        $login = (string) $history[0]['request']->getBody();
        self::assertStringContainsString('<extURI>' . RfcNamespaces::SEC_DNS . '</extURI>', $login);
        self::assertStringContainsString('<extURI>' . ItNamespaces::EXTSEC_DNS . '</extURI>', $login);
        self::assertStringContainsString('<secDNS:all>true</secDNS:all>', (string) $history[1]['request']->getBody());
        self::assertSame('pendingUpdate', $response->targetStatus?->compound());
    }

    public function testNotAccreditedLoginDeclaresNeitherNamespace(): void
    {
        $history = [];
        self::client(false, 'it/domain-info-response.xml', $history)->domainInfo('esempio.it');

        $login = (string) $history[0]['request']->getBody();
        self::assertStringNotContainsString(RfcNamespaces::SEC_DNS, $login);
        self::assertStringNotContainsString(ItNamespaces::EXTSEC_DNS, $login);
    }

    public function testNotAccreditedClientRejectsDsRecordsBeforeSending(): void
    {
        $history = [];
        $client  = self::client(false, 'it/domain-update-pendingupdate-response.xml', $history);

        try {
            $client->domainUpdate(ItDomainUpdateData::dsRecords('esempio.it', new SecDnsUpdateData(removeAll: true)));
            self::fail('Expected InvalidArgumentException');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('dnssecAccredited: true', $e->getMessage());
        }

        self::assertSame([], $history);
    }
}
