<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Eurid;

use Eppresso\Command\Domain\Dto\DomainUpdateData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainUpdateData;
use Eppresso\Command\Eurid\EuridDomainUpdate;
use PHPUnit\Framework\TestCase;

final class EuridDomainUpdateTest extends TestCase
{
    public function testToXmlWithRfcChangeOnly(): void
    {
        $command = new EuridDomainUpdate(new EuridDomainUpdateData(
            base: new DomainUpdateData(name: 'example.eu', newRegistrant: 'c9999999'),
        ));
        $xml = $command->toXml();

        self::assertStringContainsString('domain:update', $xml);
        self::assertStringContainsString('domain:chg', $xml);
        self::assertStringContainsString('c9999999', $xml);
        self::assertStringNotContainsString('domain-ext:update', $xml);
    }

    public function testToXmlWithEuridExtensionChange(): void
    {
        $command = new EuridDomainUpdate(new EuridDomainUpdateData(
            base:              new DomainUpdateData(name: 'example.eu'),
            addOnsiteContacts: ['c5555555'],
            addNsgroups:       ['new-nsgroup'],
        ));
        $xml = $command->toXml();

        self::assertStringContainsString('domain-ext:update', $xml);
        self::assertStringContainsString('domain-ext:add', $xml);
        self::assertStringContainsString('type="onsite"', $xml);
        self::assertStringContainsString('c5555555', $xml);
        self::assertStringContainsString('domain-ext:nsgroup', $xml);
        self::assertStringContainsString('new-nsgroup', $xml);
    }

    public function testToXmlWithResellerContact(): void
    {
        $command = new EuridDomainUpdate(new EuridDomainUpdateData(
            base:               new DomainUpdateData(name: 'example.eu'),
            addResellerContact: 'c6666666',
        ));
        $xml = $command->toXml();

        self::assertStringContainsString('domain-ext:contact', $xml);
        self::assertStringContainsString('type="reseller"', $xml);
        self::assertStringContainsString('c6666666', $xml);
    }

    public function testStringNameserversAreRenderedAsHostAttr(): void
    {
        $command = new EuridDomainUpdate(new EuridDomainUpdateData(
            base: new DomainUpdateData(name: 'example.eu', addNameservers: ['ns1.example.eu']),
        ));
        $xml = $command->toXml();

        self::assertStringContainsString('domain:hostAttr', $xml);
        self::assertStringContainsString('domain:hostName', $xml);
        self::assertStringNotContainsString('domain:hostObj', $xml);
    }

    public function testThrowsWhenNoChanges(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new EuridDomainUpdate(new EuridDomainUpdateData(
            base: new DomainUpdateData(name: 'example.eu'),
        ));
    }
}
