<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Host;

use Eppresso\Enum\HostAddressType;
use Eppresso\Enum\HostStatus;
use Eppresso\Response\Host\HostInfoResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class HostInfoResponseTest extends TestCase
{
    private static function loadFixture(): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/rfc/host-info-response.xml');
        self::assertNotFalse($xml);
        return new XmlParser($xml);
    }

    public function testReturnsCorrectType(): void
    {
        $response = HostInfoResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(HostInfoResponse::class, $response);
    }

    public function testHostName(): void
    {
        $response = HostInfoResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ns1.example.com', $response->host->name);
    }

    public function testHostRoid(): void
    {
        $response = HostInfoResponse::fromXmlParser(self::loadFixture());
        self::assertSame('NS1_EXAMPLE1-REP', $response->host->roid);
    }

    public function testStatuses(): void
    {
        $response = HostInfoResponse::fromXmlParser(self::loadFixture());
        self::assertCount(2, $response->host->statuses);
        self::assertContains(HostStatus::Linked, $response->host->statuses);
        self::assertContains(HostStatus::ClientUpdateProhibited, $response->host->statuses);
    }

    public function testAddresses(): void
    {
        $response  = HostInfoResponse::fromXmlParser(self::loadFixture());
        $addresses = $response->host->addresses;

        self::assertCount(3, $addresses);
        self::assertSame('192.0.2.2', $addresses[0]->address);
        self::assertSame(HostAddressType::V4, $addresses[0]->type);
        self::assertSame('1080:0:0:0:8:800:200C:417A', $addresses[2]->address);
        self::assertSame(HostAddressType::V6, $addresses[2]->type);
    }

    public function testClID(): void
    {
        $response = HostInfoResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ClientY', $response->host->clID);
    }

    public function testDates(): void
    {
        $response = HostInfoResponse::fromXmlParser(self::loadFixture());
        $host     = $response->host;

        self::assertInstanceOf(\DateTimeImmutable::class, $host->crDate);
        self::assertInstanceOf(\DateTimeImmutable::class, $host->upDate);
        self::assertInstanceOf(\DateTimeImmutable::class, $host->trDate);
        self::assertSame('1999', $host->crDate->format('Y'));
        self::assertSame('2000', $host->trDate->format('Y'));
    }

    public function testTransactionIds(): void
    {
        $response = HostInfoResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ABC-12345', $response->clTRID);
        self::assertSame('54322-XYZ', $response->svTRID);
    }
}
