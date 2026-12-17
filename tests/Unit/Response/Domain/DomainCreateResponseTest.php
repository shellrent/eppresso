<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Domain;

use Eppresso\Response\Domain\DomainCreateResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class DomainCreateResponseTest extends TestCase
{
    private static function loadFixture(): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/rfc/domain-create-response.xml');
        self::assertNotFalse($xml);
        return new XmlParser($xml);
    }

    public function testReturnsCorrectType(): void
    {
        $response = DomainCreateResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(DomainCreateResponse::class, $response);
    }

    public function testName(): void
    {
        $response = DomainCreateResponse::fromXmlParser(self::loadFixture());
        self::assertSame('example.com', $response->name);
    }

    public function testCrDateIsDateTimeImmutable(): void
    {
        $response = DomainCreateResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(\DateTimeImmutable::class, $response->crDate);
    }

    public function testExDateIsDateTimeImmutable(): void
    {
        $response = DomainCreateResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(\DateTimeImmutable::class, $response->exDate);
    }

    public function testCrDateValue(): void
    {
        $response = DomainCreateResponse::fromXmlParser(self::loadFixture());
        self::assertSame('1999-04-03', $response->crDate->format('Y-m-d'));
    }

    public function testExDateValue(): void
    {
        $response = DomainCreateResponse::fromXmlParser(self::loadFixture());
        self::assertSame('2001-04-03', $response->exDate?->format('Y-m-d'));
    }

    public function testTransactionIds(): void
    {
        $response = DomainCreateResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ABC-12345', $response->clTRID);
        self::assertSame('54321-XYZ', $response->svTRID);
    }
}
