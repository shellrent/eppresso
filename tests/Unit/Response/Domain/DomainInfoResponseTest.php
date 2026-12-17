<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Domain;

use Eppresso\Enum\DomainStatus;
use Eppresso\Response\Domain\DomainInfoResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class DomainInfoResponseTest extends TestCase
{
    private static function loadFixture(): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/rfc/domain-info-response.xml');
        self::assertNotFalse($xml);
        return new XmlParser($xml);
    }

    public function testReturnsCorrectType(): void
    {
        $response = DomainInfoResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(DomainInfoResponse::class, $response);
    }

    public function testDomainName(): void
    {
        $response = DomainInfoResponse::fromXmlParser(self::loadFixture());
        self::assertSame('example.com', $response->domain->name);
    }

    public function testDomainRoid(): void
    {
        $response = DomainInfoResponse::fromXmlParser(self::loadFixture());
        self::assertSame('EXAMPLE1-REP', $response->domain->roid);
    }

    public function testStatuses(): void
    {
        $response = DomainInfoResponse::fromXmlParser(self::loadFixture());
        self::assertCount(2, $response->domain->statuses);
        self::assertContains(DomainStatus::Ok, $response->domain->statuses);
        self::assertContains(DomainStatus::ClientTransferProhibited, $response->domain->statuses);
    }

    public function testRegistrant(): void
    {
        $response = DomainInfoResponse::fromXmlParser(self::loadFixture());
        self::assertSame('jd1234', $response->domain->registrant);
    }

    public function testContacts(): void
    {
        $response = DomainInfoResponse::fromXmlParser(self::loadFixture());
        self::assertCount(2, $response->domain->contacts);
        self::assertSame('sh8013', $response->domain->contacts[0]->id);
    }

    public function testNameservers(): void
    {
        $response = DomainInfoResponse::fromXmlParser(self::loadFixture());
        self::assertCount(2, $response->domain->nameservers);
        self::assertSame('ns1.example.com', $response->domain->nameservers[0]->hostName);
        self::assertSame('ns1.example.net', $response->domain->nameservers[1]->hostName);
    }

    public function testSubordinateHosts(): void
    {
        $response = DomainInfoResponse::fromXmlParser(self::loadFixture());
        self::assertCount(2, $response->domain->subordinateHosts);
        self::assertContains('ns1.example.com', $response->domain->subordinateHosts);
    }

    public function testClID(): void
    {
        $response = DomainInfoResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ClientX', $response->domain->clID);
    }

    public function testDates(): void
    {
        $response = DomainInfoResponse::fromXmlParser(self::loadFixture());
        $domain   = $response->domain;

        self::assertInstanceOf(\DateTimeImmutable::class, $domain->crDate);
        self::assertInstanceOf(\DateTimeImmutable::class, $domain->upDate);
        self::assertInstanceOf(\DateTimeImmutable::class, $domain->exDate);
        self::assertInstanceOf(\DateTimeImmutable::class, $domain->trDate);
        self::assertSame('1999', $domain->crDate->format('Y'));
        self::assertSame('2005', $domain->exDate->format('Y'));
    }

    public function testAuthInfo(): void
    {
        $response = DomainInfoResponse::fromXmlParser(self::loadFixture());
        self::assertSame('2fooBAR', $response->domain->authInfo);
    }

    public function testTransactionIds(): void
    {
        $response = DomainInfoResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ABC-12345', $response->clTRID);
        self::assertSame('54322-XYZ', $response->svTRID);
    }
}
