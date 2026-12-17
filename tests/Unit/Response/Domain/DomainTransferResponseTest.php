<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Domain;

use Eppresso\Enum\TransferStatus;
use Eppresso\Response\Domain\DomainTransferResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class DomainTransferResponseTest extends TestCase
{
    private static function loadFixture(): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/rfc/domain-transfer-request-response.xml');
        self::assertNotFalse($xml);
        return new XmlParser($xml);
    }

    public function testReturnsCorrectType(): void
    {
        $response = DomainTransferResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(DomainTransferResponse::class, $response);
    }

    public function testName(): void
    {
        $response = DomainTransferResponse::fromXmlParser(self::loadFixture());
        self::assertSame('example.com', $response->name);
    }

    public function testTrStatusIsPendingEnum(): void
    {
        $response = DomainTransferResponse::fromXmlParser(self::loadFixture());
        self::assertSame(TransferStatus::Pending, $response->trStatus);
    }

    public function testReID(): void
    {
        $response = DomainTransferResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ClientX', $response->reID);
    }

    public function testAcID(): void
    {
        $response = DomainTransferResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ClientY', $response->acID);
    }

    public function testReDateIsDateTimeImmutable(): void
    {
        $response = DomainTransferResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(\DateTimeImmutable::class, $response->reDate);
        self::assertSame('2000-06-08', $response->reDate->format('Y-m-d'));
    }

    public function testAcDateIsDateTimeImmutable(): void
    {
        $response = DomainTransferResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(\DateTimeImmutable::class, $response->acDate);
        self::assertSame('2000-06-13', $response->acDate->format('Y-m-d'));
    }

    public function testExDateIsDateTimeImmutable(): void
    {
        $response = DomainTransferResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(\DateTimeImmutable::class, $response->exDate);
        self::assertSame('2002-09-08', $response->exDate->format('Y-m-d'));
    }

    public function testTransactionIds(): void
    {
        $response = DomainTransferResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ABC-12345', $response->clTRID);
        self::assertSame('54322-XYZ', $response->svTRID);
    }
}
