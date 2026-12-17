<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client\ItCom;

use Eppresso\Client\ItComClient;
use Eppresso\Model\AuthInfo;
use Eppresso\Tests\Support\Log\ArrayLogger;
use Eppresso\Xml\Namespace\RfcNamespaces;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Log\LogLevel;

/**
 * Transfer codes as RFC 9154 asks, and the warning for data moved into extValue (RFC 9038), on
 * the .it.com client.
 */
final class ItComSecureAuthInfoTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../../fixtures/xml/';

    /** @var array<int, array{request: RequestInterface, response: mixed}> */
    private array $history = [];

    private ArrayLogger $logger;

    protected function setUp(): void
    {
        $this->logger = new ArrayLogger();
    }

    public function testSetTransferCodeGeneratesASecureCode(): void
    {
        $client = $this->client([self::fixture('rfc/domain-update-response.xml')]);

        $code = $client->setTransferCode('example.it.com');

        self::assertSame(AuthInfo::DEFAULT_LENGTH, strlen($code));
        $sent = (string) $this->history[1]['request']->getBody();
        self::assertStringContainsString(
            '<domain:chg><domain:authInfo><domain:pw>' . htmlspecialchars($code, ENT_NOQUOTES) . '</domain:pw>',
            $sent,
        );
    }

    public function testSetTransferCodeWithAGivenCode(): void
    {
        $client = $this->client([self::fixture('rfc/domain-update-response.xml')]);

        self::assertSame('Given-Code-2026!x', $client->setTransferCode('example.it.com', 'Given-Code-2026!x'));
    }

    public function testABlankCodeIsRejected(): void
    {
        $client = $this->client([]);

        $this->expectException(\InvalidArgumentException::class);
        $client->setTransferCode('example.it.com', ' ');
    }

    public function testRemoveTransferCodeSendsNull(): void
    {
        $client = $this->client([self::fixture('rfc/domain-update-response.xml')]);

        $client->removeTransferCode('example.it.com');

        self::assertStringContainsString(
            '<domain:chg><domain:authInfo><domain:null/></domain:authInfo></domain:chg>',
            (string) $this->history[1]['request']->getBody(),
        );
    }

    public function testTheLoginDeclaresTheRfcPractices(): void
    {
        $client = $this->client([self::fixture('rfc/domain-update-response.xml')]);

        $client->removeTransferCode('example.it.com');

        $login = (string) $this->history[0]['request']->getBody();
        self::assertStringContainsString(RfcNamespaces::SECURE_AUTHINFO_TRANSFER, $login);
        self::assertStringContainsString(RfcNamespaces::UNHANDLED_NAMESPACES, $login);
    }

    public function testDataMovedIntoExtValueIsLoggedAsAWarning(): void
    {
        $client = $this->client([self::fixture('rfc/domain-info-unhandled-rgp-response.xml')]);

        $info = $client->domainInfo('example.com');

        self::assertTrue($info->isRestorable());
        $warnings = $this->logger->at(LogLevel::WARNING);
        self::assertSame('EPP response data in namespaces not declared at login', $warnings[0]['message']);
        self::assertSame([RfcNamespaces::RGP], $warnings[0]['context']['namespaces']);
    }

    public function testGeneratedCodesAreStrong(): void
    {
        $codes = [];
        for ($i = 0; $i < 50; $i++) {
            $code = AuthInfo::generate();
            self::assertMatchesRegularExpression('/^[\x21-\x7E]{20}$/', $code);
            self::assertMatchesRegularExpression('/[A-Z]/', $code);
            self::assertMatchesRegularExpression('/[a-z]/', $code);
            self::assertMatchesRegularExpression('/\d/', $code);
            self::assertMatchesRegularExpression('/[^A-Za-z\d]/', $code);
            $codes[] = $code;
        }

        self::assertCount(50, array_unique($codes));
        self::assertSame(32, strlen(AuthInfo::generate(32)));

        $this->expectException(\InvalidArgumentException::class);
        AuthInfo::generate(19);
    }

    /**
     * @param list<Response> $responses After the login.
     */
    private function client(array $responses): ItComClient
    {
        $login = new Response(200, [], '<?xml version="1.0" encoding="UTF-8"?>'
            . '<epp xmlns="urn:ietf:params:xml:ns:epp-1.0"><response><result code="1000"><msg>ok</msg></result>'
            . '<trID><svTRID>sv-login</svTRID></trID></response></epp>');
        $stack = HandlerStack::create(new MockHandler([$login, ...$responses]));
        $stack->push(Middleware::history($this->history));

        return new ItComClient(
            baseUrl:    'https://epp.test.example',
            login:      'registrar',
            password:   'api-key-0123456789',
            httpClient: new Client(['handler' => $stack]),
            logger:     $this->logger,
        );
    }

    private static function fixture(string $name): Response
    {
        return new Response(200, [], (string) file_get_contents(self::FIXTURES . $name));
    }
}
