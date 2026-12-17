<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Host;

use Eppresso\Response\Host\HostCheckResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class HostCheckResponseTest extends TestCase
{
    private static function loadFixture(): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/rfc/host-check-response.xml');
        self::assertNotFalse($xml);
        return new XmlParser($xml);
    }

    public function testReturnsCorrectType(): void
    {
        $response = HostCheckResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(HostCheckResponse::class, $response);
    }

    public function testResultsCount(): void
    {
        $response = HostCheckResponse::fromXmlParser(self::loadFixture());
        self::assertCount(3, $response->results);
    }

    public function testAvailableHost(): void
    {
        $response = HostCheckResponse::fromXmlParser(self::loadFixture());
        $result   = $response->results[0];

        self::assertSame('ns1.example.com', $result->name);
        self::assertTrue($result->available);
        self::assertNull($result->reason);
    }

    public function testUnavailableHostWithReason(): void
    {
        $response = HostCheckResponse::fromXmlParser(self::loadFixture());
        $result   = $response->results[1];

        self::assertSame('ns2.example.com', $result->name);
        self::assertFalse($result->available);
        self::assertSame('In use', $result->reason);
    }

    public function testTransactionIds(): void
    {
        $response = HostCheckResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ABC-12345', $response->clTRID);
        self::assertSame('54322-XYZ', $response->svTRID);
    }
}
