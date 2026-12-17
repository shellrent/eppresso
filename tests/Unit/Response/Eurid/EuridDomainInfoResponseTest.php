<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Eurid;

use Eppresso\Response\Eurid\EuridDomainInfoResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class EuridDomainInfoResponseTest extends TestCase
{
    private function loadFixture(string $name): XmlParser
    {
        $path = __DIR__ . '/../../../fixtures/xml/eurid/' . $name;
        $xml  = file_get_contents($path);
        self::assertNotFalse($xml, "Fixture not found: $name");
        return new XmlParser($xml);
    }

    public function testDomainNameIsParsed(): void
    {
        $parser   = $this->loadFixture('domain-info-response.xml');
        $response = EuridDomainInfoResponse::fromXmlParser($parser);

        self::assertSame('example.eu', $response->domain->base->name);
    }

    public function testExtDataIsNotNull(): void
    {
        $parser   = $this->loadFixture('domain-info-response.xml');
        $response = EuridDomainInfoResponse::fromXmlParser($parser);

        self::assertNotNull($response->domain->extData);
    }

    public function testOnHoldIsFalse(): void
    {
        $parser   = $this->loadFixture('domain-info-response.xml');
        $response = EuridDomainInfoResponse::fromXmlParser($parser);

        self::assertFalse($response->domain->extData?->onHold);
    }

    public function testQuarantinedIsFalse(): void
    {
        $parser   = $this->loadFixture('domain-info-response.xml');
        $response = EuridDomainInfoResponse::fromXmlParser($parser);

        self::assertFalse($response->domain->extData?->quarantined);
    }

    public function testOnsiteContactIsParsed(): void
    {
        $parser   = $this->loadFixture('domain-info-response.xml');
        $response = EuridDomainInfoResponse::fromXmlParser($parser);

        self::assertCount(1, $response->domain->extData->onsiteContacts ?? []);
        self::assertSame('c2222222', $response->domain->extData?->onsiteContacts[0]);
    }

    public function testNsgroupIsParsed(): void
    {
        $parser   = $this->loadFixture('domain-info-response.xml');
        $response = EuridDomainInfoResponse::fromXmlParser($parser);

        self::assertCount(1, $response->domain->extData->nsgroups ?? []);
        self::assertSame('my-nsgroup', $response->domain->extData?->nsgroups[0]);
    }

    public function testKeygroupIsParsed(): void
    {
        $parser   = $this->loadFixture('domain-info-response.xml');
        $response = EuridDomainInfoResponse::fromXmlParser($parser);

        self::assertSame('my-keygroup', $response->domain->extData?->keygroup);
    }

    public function testRegistrarReferenceIsParsed(): void
    {
        $response = EuridDomainInfoResponse::fromXmlParser($this->loadFixture('domain-info-response.xml'));

        self::assertSame('order/2024-0115_a', $response->domain->extData?->registrarReference);
    }

    public function testDnssecKeysAreParsed(): void
    {
        $domain = EuridDomainInfoResponse::fromXmlParser($this->loadFixture('domain-info-keys-response.xml'))->domain;

        self::assertCount(2, $domain->keyData);
        self::assertSame(256, $domain->keyData[0]->flags);
        self::assertSame(3, $domain->keyData[0]->protocol);
        self::assertSame(7, $domain->keyData[0]->alg);
        self::assertSame(257, $domain->keyData[1]->flags);
        self::assertStringStartsWith('AwEAAaPjgcfoxJ1C5lJu', $domain->keyData[1]->pubKey);
    }

    public function testTheOfficialExampleGivesEveryFieldOfDomainExt(): void
    {
        $ext = EuridDomainInfoResponse::fromXmlParser($this->loadFixture('domain-info-official-response.xml'))
            ->domain->extData;

        self::assertNotNull($ext);
        self::assertFalse($ext->onHold);
        self::assertFalse($ext->reserved);
        self::assertFalse($ext->quarantined);
        self::assertFalse($ext->suspended);
        self::assertFalse($ext->seized);
        self::assertFalse($ext->delayed);
        self::assertSame(['c2295'], $ext->onsiteContacts);
        self::assertSame(['nsgroup-102021120830', 'nsgroup-102019228388'], $ext->nsgroups);
        self::assertSame(7, $ext->maxExtensionPeriod);
        self::assertSame('BE', $ext->registrantCountry);
        self::assertNull($ext->deletionDate);
    }

    public function testAScheduledDeletionDateIsParsed(): void
    {
        $ext = EuridDomainInfoResponse::fromXmlParser($this->loadFixture('domain-info-scheduled-deletion-response.xml'))
            ->domain->extData;

        self::assertNotNull($ext);
        self::assertEquals(new \DateTimeImmutable('2024-03-10T10:41:29.675Z'), $ext->deletionDate);
        self::assertSame(9, $ext->maxExtensionPeriod);
    }

    public function testTheIdnFormsOfTheDomainAreParsedNotThoseOfTheNameServers(): void
    {
        $domain = EuridDomainInfoResponse::fromXmlParser($this->loadFixture('domain-info-idn-response.xml'))->domain;

        self::assertSame('xn--80adbeadbhzhddejt0e9bxb3cwd.xn--e1a4c', $domain->idn?->ace);
        self::assertSame('вмкйршаудхыийведйкгг.ею', $domain->idn->unicode);
    }

    public function testTransactionIds(): void
    {
        $parser   = $this->loadFixture('domain-info-response.xml');
        $response = EuridDomainInfoResponse::fromXmlParser($parser);

        self::assertSame('eu-domain-info-001', $response->clTRID);
        self::assertSame('srv-eu-di-001', $response->svTRID);
    }

    /**
     * Only the "onsite" value of the June 2026 guidelines is an on-site contact.
     */
    public function testHyphenatedOnsiteTypeIsNotAnOnsiteContact(): void
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/eurid/domain-info-response.xml');
        self::assertIsString($xml);

        $response = EuridDomainInfoResponse::fromXmlParser(
            new XmlParser(str_replace('type="onsite"', 'type="on-site"', $xml)),
        );

        self::assertSame([], $response->domain->extData->onsiteContacts ?? null);
    }
}
