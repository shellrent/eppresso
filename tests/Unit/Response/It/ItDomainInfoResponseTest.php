<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\It;

use Eppresso\Enum\ContactStatus;
use Eppresso\Enum\DomainStatus;
use Eppresso\Enum\HostAddressType;
use Eppresso\Enum\It\EntityType;
use Eppresso\Enum\It\ItOwnStatus;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Enum\RgpStatus;
use Eppresso\Response\It\ItDomainInfoResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ItDomainInfoResponseTest extends TestCase
{
    private static function parse(string $fixture): ItDomainInfoResponse
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/it/' . $fixture);
        self::assertIsString($xml, "Fixture not found: $fixture");

        return ItDomainInfoResponse::fromXmlParser(new XmlParser($xml));
    }

    public function testRfcDataIsParsed(): void
    {
        $response = self::parse('domain-info-response.xml');
        $domain   = $response->domain->base;

        self::assertSame('esempio.it', $domain->name);
        self::assertSame('REG001', $domain->registrant);
        // Guidelines v4.0 removed admin and tech contacts: only the registrant is returned.
        self::assertSame([], $domain->contacts);
        self::assertCount(2, $domain->nameservers);
        self::assertSame('ns1.esempio.it', $domain->nameservers[0]->hostName);
        self::assertSame('ABC-12345', $response->clTRID);
        self::assertSame('fd505964-ddac-4b21-b2b6-54423be597d3', $response->svTRID);
    }

    /**
     * @return iterable<string, array{string, list<DomainStatus>, list<RgpStatus>, list<ItOwnStatus>, string}>
     */
    public static function statuses(): iterable
    {
        yield 'ok' => ['domain-info-response.xml', [DomainStatus::Ok], [], [], 'ok'];
        yield 'inactive/dnsHold' => [
            'domain-info-dnshold-response.xml',
            [DomainStatus::Inactive],
            [],
            [ItOwnStatus::DnsHold],
            'inactive/dnsHold',
        ];
        yield 'ok/autoRenewPeriod' => [
            'domain-info-autorenew-response.xml',
            [DomainStatus::Ok],
            [RgpStatus::AutoRenewPeriod],
            [],
            'ok/autoRenewPeriod',
        ];
        yield 'pendingDelete/redemptionPeriod' => [
            'domain-info-redemption-response.xml',
            [DomainStatus::PendingDelete],
            [RgpStatus::RedemptionPeriod],
            [],
            'pendingDelete/redemptionPeriod',
        ];
        yield 'pendingUpdate with a client constraint' => [
            'domain-info-pendingupdate-response.xml',
            [DomainStatus::PendingUpdate, DomainStatus::ClientTransferProhibited],
            [],
            [],
            'pendingUpdate/clientTransferProhibited',
        ];
    }

    /**
     * @param list<DomainStatus> $statuses
     * @param list<RgpStatus>    $rgpStatuses
     * @param list<ItOwnStatus>  $ownStatuses
     */
    #[DataProvider('statuses')]
    public function testStatusCombinesDomainRgpAndOwnStatuses(
        string $fixture,
        array $statuses,
        array $rgpStatuses,
        array $ownStatuses,
        string $compound,
    ): void {
        $status = self::parse($fixture)->domain->status;

        self::assertSame($statuses, $status->statuses);
        self::assertSame($rgpStatuses, $status->rgpStatuses);
        self::assertSame($ownStatuses, $status->ownStatuses);
        self::assertSame([], $status->unknown);
        self::assertSame($compound, $status->compound());
        self::assertSame($compound, (string) $status);
    }

    public function testHasChecksEveryKindOfStatus(): void
    {
        $dnsHold = self::parse('domain-info-dnshold-response.xml')->domain->status;
        self::assertTrue($dnsHold->has(DomainStatus::Inactive));
        self::assertTrue($dnsHold->has(ItOwnStatus::DnsHold));
        self::assertFalse($dnsHold->has(DomainStatus::Ok));
        self::assertFalse($dnsHold->has(RgpStatus::RedemptionPeriod));

        $redemption = self::parse('domain-info-redemption-response.xml')->domain->status;
        self::assertTrue($redemption->has(RgpStatus::RedemptionPeriod));
        self::assertFalse($redemption->has(RgpStatus::PendingDelete));
    }

    public function testUnknownStatusesAreKept(): void
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/it/domain-info-dnshold-response.xml');
        self::assertIsString($xml);
        $xml = str_replace('s="dnsHold"', 's="futureStatus"', $xml);

        $status = ItDomainInfoResponse::fromXmlParser(new XmlParser($xml))->domain->status;

        self::assertSame([], $status->ownStatuses);
        self::assertSame(['futureStatus'], $status->unknown);
        self::assertSame('inactive/futureStatus', $status->compound());
    }

    public function testNsToValidateIsEmptyWithoutTheExtension(): void
    {
        self::assertSame([], self::parse('domain-info-response.xml')->domain->nsToValidate);
    }

    public function testNsToValidateOfADomainInDnsHold(): void
    {
        $domain = self::parse('domain-info-dnshold-response.xml')->domain;

        self::assertSame([], $domain->base->nameservers);
        self::assertSame(
            ['ns1.esempio.it', 'ns2.esempio.it', 'dns.dominio.net', 'dns.dominio.com'],
            array_map(static fn ($ns) => $ns->hostName, $domain->nsToValidate),
        );
    }

    public function testNsToValidateOfADomainInPendingUpdateKeepsTheValidatedConfiguration(): void
    {
        $domain = self::parse('domain-info-pendingupdate-response.xml')->domain;

        self::assertSame(
            ['ns1.esempio.it', 'ns2.esempio.it'],
            array_map(static fn ($ns) => $ns->hostName, $domain->base->nameservers),
        );
        self::assertCount(2, $domain->nsToValidate);
        self::assertSame('dns.dominio.net', $domain->nsToValidate[0]->hostName);
        self::assertSame([], $domain->nsToValidate[0]->addresses);

        $glue = $domain->nsToValidate[1];
        self::assertSame('ns3.esempio.it', $glue->hostName);
        self::assertCount(2, $glue->addresses);
        self::assertSame('2001:db8::3', $glue->addresses[1]->address);
        self::assertSame(HostAddressType::V6, $glue->addresses[1]->type);
    }

    public function testRegistrantContactIsNullWithoutInfContacts(): void
    {
        self::assertNull(self::parse('domain-info-response.xml')->domain->registrantContact);
    }

    public function testRegistrantContactFromInfContacts(): void
    {
        $domain     = self::parse('domain-info-infcontacts-response.xml')->domain;
        $registrant = $domain->registrantContact;

        self::assertNotNull($registrant);
        self::assertSame('MR0001', $domain->base->registrant);
        self::assertSame('MR0001', $registrant->base->id);
        self::assertSame('ITNIC-326982', $registrant->base->roid);
        self::assertSame([ContactStatus::Ok, ContactStatus::Linked], $registrant->base->statuses);
        self::assertSame(PostalInfoType::Loc, $registrant->base->postalInfo[0]->type);
        self::assertSame('Mario Rossi', $registrant->base->postalInfo[0]->name);
        self::assertSame(['Via Moruzzi, 1'], $registrant->base->postalInfo[0]->addr->street);
        self::assertSame('+39.050315111', $registrant->base->voice?->number);
        self::assertSame('mario.rossi@esempio.it', $registrant->base->email);
        self::assertTrue($registrant->consentForPublishing);
        self::assertNotNull($registrant->registrant);
        self::assertSame('IT', $registrant->registrant->nationalityCode);
        self::assertSame(EntityType::ItalianAndForeignNaturalPerson, $registrant->registrant->entityType);
        self::assertSame('RSSMRA64C14G702Q', $registrant->registrant->regCode);
    }

    public function testUnsignedDomainHasNoDsRecords(): void
    {
        $domain = self::parse('domain-info-response.xml')->domain;

        self::assertSame([], $domain->dsData);
        self::assertSame([], $domain->dsDataToValidate);
        self::assertFalse($domain->removeAllDsToValidate);
    }

    public function testSignedDomainInDnsHoldHasTheDsRecordToValidate(): void
    {
        $domain = self::parse('domain-info-dnssec-dnshold-response.xml')->domain;

        self::assertSame('inactive/dnsHold', $domain->status->compound());
        self::assertSame([], $domain->dsData);
        self::assertCount(1, $domain->dsDataToValidate);
        self::assertSame(12345, $domain->dsDataToValidate[0]->keyTag);
        self::assertSame('4347d0f8ba661234a8eadc005e2e1d1b646c9682', $domain->dsDataToValidate[0]->digest);
    }

    public function testValidatedDsRecord(): void
    {
        $domain = self::parse('domain-info-dnssec-ok-response.xml')->domain;

        self::assertCount(1, $domain->dsData);
        self::assertSame(3, $domain->dsData[0]->alg);
        self::assertSame(1, $domain->dsData[0]->digestType);
        self::assertSame([], $domain->dsDataToValidate);
    }

    public function testPendingUpdateWithNewNameserversAndDsRecord(): void
    {
        $domain = self::parse('domain-info-dnssec-pendingupdate-response.xml')->domain;

        $names = static fn (array $nameservers): array => array_map(static fn ($ns) => $ns->hostName, $nameservers);
        self::assertSame(['m.dns.it', 'j.dns.it'], $names($domain->base->nameservers));
        self::assertSame(['n.dns.it', 'k.dns.it'], $names($domain->nsToValidate));
        self::assertSame(12345, $domain->dsData[0]->keyTag);
        self::assertSame(45063, $domain->dsDataToValidate[0]->keyTag);
        self::assertSame(2, $domain->dsDataToValidate[0]->digestType);
        self::assertFalse($domain->removeAllDsToValidate);
    }

    public function testRemovalOfEveryDsRecordWaitingForValidation(): void
    {
        $domain = self::parse('domain-info-dnssec-remove-all-response.xml')->domain;

        self::assertCount(1, $domain->dsData);
        self::assertSame([], $domain->dsDataToValidate);
        self::assertTrue($domain->removeAllDsToValidate);
    }
}
