<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Eurid;

use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainCreateData;
use Eppresso\Command\Eurid\EuridDomainCreate;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Model\Period;
use PHPUnit\Framework\TestCase;

final class EuridDomainCreateTest extends TestCase
{
    /**
     * @param array<string|\Eppresso\Model\Nameserver> $nameservers
     */
    private function makeBase(
        ?string $billingContact = 'c1111111',
        ?string $techContact = 'c9876543',
        array $nameservers = [],
    ): DomainCreateData {
        return new DomainCreateData(
            name:           'example.eu',
            period:         new Period(value: 1, unit: PeriodUnit::Year),
            nameservers:    $nameservers,
            registrant:     'c4382948',
            techContact:    $techContact,
            billingContact: $billingContact,
        );
    }

    public function testToXmlContainsDomainCreate(): void
    {
        $command = new EuridDomainCreate(new EuridDomainCreateData(base: $this->makeBase()));
        $xml     = $command->toXml();

        self::assertStringContainsString('domain:create', $xml);
        self::assertStringContainsString('example.eu', $xml);
        self::assertStringContainsString('c4382948', $xml);
    }

    public function testToXmlContainsBillingContact(): void
    {
        $command = new EuridDomainCreate(new EuridDomainCreateData(base: $this->makeBase()));
        $xml     = $command->toXml();

        self::assertStringContainsString('type="billing"', $xml);
        self::assertStringContainsString('c1111111', $xml);
    }

    public function testToXmlWithExtensionData(): void
    {
        $command = new EuridDomainCreate(new EuridDomainCreateData(
            base:           $this->makeBase(),
            onsiteContacts: ['c2222222'],
            nsgroups:       ['my-nsgroup'],
            keygroup:       'my-keygroup',
        ));
        $xml = $command->toXml();

        self::assertStringContainsString('domain-ext:create', $xml);
        self::assertStringContainsString('type="onsite"', $xml);
        self::assertStringContainsString('c2222222', $xml);
        self::assertStringContainsString('domain-ext:nsgroup', $xml);
        self::assertStringContainsString('my-nsgroup', $xml);
        self::assertStringContainsString('domain-ext:keygroup', $xml);
        self::assertStringContainsString('my-keygroup', $xml);
    }

    public function testToXmlWithoutExtensionDataHasNoExtensionBlock(): void
    {
        $command = new EuridDomainCreate(new EuridDomainCreateData(base: $this->makeBase()));
        $xml     = $command->toXml();

        self::assertStringNotContainsString('domain-ext:create', $xml);
    }

    public function testThrowsWhenNoBillingContact(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $command = new EuridDomainCreate(new EuridDomainCreateData(
            base: $this->makeBase(billingContact: null),
        ));
    }

    public function testThrowsWhenNoTechOrOnsiteContact(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $command = new EuridDomainCreate(new EuridDomainCreateData(
            base: $this->makeBase(techContact: null),
        ));
    }

    public function testOnsiteContactCanReplaceTechContact(): void
    {
        $command = new EuridDomainCreate(new EuridDomainCreateData(
            base: $this->makeBase(techContact: null),
            onsiteContacts: ['c2222222'],
        ));

        self::assertStringContainsString('type="onsite"', $command->toXml());
    }

    public function testStringNameserversAreRenderedAsHostAttr(): void
    {
        $command = new EuridDomainCreate(new EuridDomainCreateData(
            base: $this->makeBase(nameservers: ['ns1.example.eu', 'ns2.example.eu']),
        ));
        $xml = $command->toXml();

        self::assertStringContainsString('domain:hostAttr', $xml);
        self::assertStringContainsString('domain:hostName', $xml);
        self::assertStringNotContainsString('domain:hostObj', $xml);
    }
}
