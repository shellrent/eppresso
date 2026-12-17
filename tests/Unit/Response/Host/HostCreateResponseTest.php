<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Host;

use Eppresso\Response\Host\HostCreateResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class HostCreateResponseTest extends TestCase
{
    private static function loadFixture(): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/rfc/host-create-response.xml');
        self::assertNotFalse($xml);
        return new XmlParser($xml);
    }

    public function testReturnsCorrectType(): void
    {
        $response = HostCreateResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(HostCreateResponse::class, $response);
    }

    public function testName(): void
    {
        $response = HostCreateResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ns1.example.com', $response->name);
    }

    public function testCrDateIsDateTimeImmutable(): void
    {
        $response = HostCreateResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(\DateTimeImmutable::class, $response->crDate);
    }

    public function testCrDateValue(): void
    {
        $response = HostCreateResponse::fromXmlParser(self::loadFixture());
        self::assertSame('1999-04-03', $response->crDate->format('Y-m-d'));
    }

    public function testTransactionIds(): void
    {
        $response = HostCreateResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ABC-12345', $response->clTRID);
        self::assertSame('54321-XYZ', $response->svTRID);
    }
}
