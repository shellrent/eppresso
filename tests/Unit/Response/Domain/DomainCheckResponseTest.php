<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Domain;

use Eppresso\Response\Domain\DomainCheckResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class DomainCheckResponseTest extends TestCase
{
    private static function loadFixture(): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/rfc/domain-check-response.xml');
        self::assertNotFalse($xml);
        return new XmlParser($xml);
    }

    public function testReturnsCorrectType(): void
    {
        $response = DomainCheckResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(DomainCheckResponse::class, $response);
    }

    public function testResultsCount(): void
    {
        $response = DomainCheckResponse::fromXmlParser(self::loadFixture());
        self::assertCount(3, $response->results);
    }

    public function testAvailableDomain(): void
    {
        $response = DomainCheckResponse::fromXmlParser(self::loadFixture());
        $result   = $response->results[0];

        self::assertSame('example.com', $result->name);
        self::assertTrue($result->available);
        self::assertNull($result->reason);
    }

    public function testUnavailableDomainWithReason(): void
    {
        $response = DomainCheckResponse::fromXmlParser(self::loadFixture());
        $result   = $response->results[1];

        self::assertSame('example.net', $result->name);
        self::assertFalse($result->available);
        self::assertSame('In use', $result->reason);
    }

    public function testTransactionIds(): void
    {
        $response = DomainCheckResponse::fromXmlParser(self::loadFixture());

        self::assertSame('ABC-12345', $response->clTRID);
        self::assertSame('54322-XYZ', $response->svTRID);
    }
}
