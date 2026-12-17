<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Domain;

use Eppresso\Response\Domain\DomainRenewResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class DomainRenewResponseTest extends TestCase
{
    private static function loadFixture(): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/rfc/domain-renew-response.xml');
        self::assertNotFalse($xml);
        return new XmlParser($xml);
    }

    public function testReturnsCorrectType(): void
    {
        $response = DomainRenewResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(DomainRenewResponse::class, $response);
    }

    public function testName(): void
    {
        $response = DomainRenewResponse::fromXmlParser(self::loadFixture());
        self::assertSame('example.com', $response->name);
    }

    public function testExDateIsDateTimeImmutable(): void
    {
        $response = DomainRenewResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(\DateTimeImmutable::class, $response->exDate);
    }

    public function testExDateValue(): void
    {
        $response = DomainRenewResponse::fromXmlParser(self::loadFixture());
        self::assertSame('2005-04-03', $response->exDate?->format('Y-m-d'));
    }

    public function testTransactionIds(): void
    {
        $response = DomainRenewResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ABC-12345', $response->clTRID);
        self::assertSame('54322-XYZ', $response->svTRID);
    }
}
