<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Session;

use Eppresso\Exception\EppParseException;
use Eppresso\Response\Session\GreetingResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class GreetingResponseTest extends TestCase
{
    private string $fixtureXml;

    protected function setUp(): void
    {
        $path             = __DIR__ . '/../../../fixtures/xml/rfc/greeting-response.xml';
        $contents         = file_get_contents($path);
        self::assertNotFalse($contents, 'Fixture file must be readable');
        $this->fixtureXml = $contents;
    }

    public function testParseSvID(): void
    {
        $response = GreetingResponse::fromXml($this->fixtureXml);
        self::assertSame('Example EPP server epp.example.com', $response->svID);
    }

    public function testParseSvDate(): void
    {
        $response = GreetingResponse::fromXml($this->fixtureXml);
        self::assertSame('2000-06-08', $response->svDate->format('Y-m-d'));
    }

    public function testParseVersions(): void
    {
        $response = GreetingResponse::fromXml($this->fixtureXml);
        self::assertContains('1.0', $response->versions);
    }

    public function testParseLangs(): void
    {
        $response = GreetingResponse::fromXml($this->fixtureXml);
        self::assertContains('en', $response->langs);
        self::assertContains('fr', $response->langs);
        self::assertCount(2, $response->langs);
    }

    public function testParseObjURIs(): void
    {
        $response = GreetingResponse::fromXml($this->fixtureXml);
        self::assertContains(RfcNamespaces::DOMAIN, $response->objURIs);
        self::assertContains(RfcNamespaces::CONTACT, $response->objURIs);
        self::assertContains(RfcNamespaces::HOST, $response->objURIs);
    }

    public function testParseExtURIs(): void
    {
        $response = GreetingResponse::fromXml($this->fixtureXml);
        self::assertContains(RfcNamespaces::SEC_DNS, $response->extURIs);
    }

    public function testParseDcpAccess(): void
    {
        $response = GreetingResponse::fromXml($this->fixtureXml);
        self::assertSame('all', $response->dcp->access);
    }

    public function testParseDcpStatement(): void
    {
        $response   = GreetingResponse::fromXml($this->fixtureXml);
        $statements = $response->dcp->statements;
        self::assertCount(1, $statements);

        $stmt = $statements[0];
        self::assertContains('admin', $stmt->purposes);
        self::assertContains('prov', $stmt->purposes);
        self::assertContains('ours', $stmt->recipients);
        self::assertSame('stated', $stmt->retention);
    }

    public function testInvalidXmlThrowsEppParseException(): void
    {
        $this->expectException(EppParseException::class);
        GreetingResponse::fromXml('not-xml');
    }
}
