<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Domain;

use Eppresso\Command\Domain\Dto\DomainUpdateData;
use Eppresso\Command\Domain\DomainUpdate;
use Eppresso\Enum\ContactType;
use Eppresso\Enum\DomainStatus;
use Eppresso\Model\ContactReference;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class DomainUpdateTest extends TestCase
{
    public function testXmlIsValidDomDocument(): void
    {
        $data = new DomainUpdateData(name: 'example.com', newAuthInfo: 'newPw');
        $command = new DomainUpdate($data);
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()), 'toXml() must produce valid XML');
    }

    public function testChgOnlyOmitsAddAndRem(): void
    {
        $data = new DomainUpdateData(name: 'example.com', newAuthInfo: 'newPw');
        $command = new DomainUpdate($data);
        $xml = $command->toXml();

        self::assertStringNotContainsString('domain:add', $xml);
        self::assertStringNotContainsString('domain:rem', $xml);
        self::assertStringContainsString('domain:chg', $xml);
        self::assertStringContainsString('domain:authInfo', $xml);
        self::assertStringContainsString('newPw', $xml);
    }

    public function testChgWithRegistrant(): void
    {
        $data = new DomainUpdateData(name: 'example.com', newRegistrant: 'sh8013');
        $command = new DomainUpdate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('domain:chg', $xml);
        self::assertStringContainsString('domain:registrant', $xml);
        self::assertStringContainsString('sh8013', $xml);
    }

    public function testAddBlock(): void
    {
        $data = new DomainUpdateData(
            name:          'example.com',
            addNameservers: ['ns2.example.com'],
            addContacts:   [new ContactReference(id: 'mak21', type: ContactType::Tech)],
            addStatuses:   [DomainStatus::ClientHold],
        );
        $command = new DomainUpdate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('domain:add', $xml);
        self::assertStringContainsString('ns2.example.com', $xml);
        self::assertStringContainsString('mak21', $xml);
        self::assertStringContainsString('clientHold', $xml);
        self::assertStringNotContainsString('domain:rem', $xml);
        self::assertStringNotContainsString('domain:chg', $xml);
    }

    public function testRemBlock(): void
    {
        $data = new DomainUpdateData(
            name:          'example.com',
            remNameservers: ['ns1.example.com'],
            remContacts:   [new ContactReference(id: 'sh8013', type: ContactType::Tech)],
            remStatuses:   [DomainStatus::ClientUpdateProhibited],
        );
        $command = new DomainUpdate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('domain:rem', $xml);
        self::assertStringContainsString('ns1.example.com', $xml);
        self::assertStringContainsString('sh8013', $xml);
        self::assertStringContainsString('clientUpdateProhibited', $xml);
        self::assertStringNotContainsString('domain:add', $xml);
        self::assertStringNotContainsString('domain:chg', $xml);
    }

    public function testFullUpdateHasAllThreeBlocks(): void
    {
        $data = new DomainUpdateData(
            name:          'example.com',
            addNameservers: ['ns2.example.com'],
            addContacts:   [new ContactReference(id: 'mak21', type: ContactType::Tech)],
            addStatuses:   [DomainStatus::ClientHold],
            remNameservers: ['ns1.example.com'],
            remContacts:   [new ContactReference(id: 'sh8013', type: ContactType::Tech)],
            remStatuses:   [DomainStatus::ClientUpdateProhibited],
            newRegistrant: 'sh8013',
            newAuthInfo:   '2BARfoo',
        );
        $command = new DomainUpdate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('domain:add', $xml);
        self::assertStringContainsString('domain:rem', $xml);
        self::assertStringContainsString('domain:chg', $xml);
    }

    public function testConstructorThrowsWhenAllBlocksEmpty(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DomainUpdate(new DomainUpdateData(name: 'example.com'));
    }

    public function testXmlContainsClTRID(): void
    {
        $data = new DomainUpdateData(name: 'example.com', newAuthInfo: 'pw');
        $command = new DomainUpdate($data);
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }

    public function testXmlStructure(): void
    {
        $data = new DomainUpdateData(name: 'example.com', newAuthInfo: 'pw');
        $command = new DomainUpdate($data);
        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('domain', RfcNamespaces::DOMAIN);

        $updateNodes = $xpath->query('//epp:epp/epp:command/epp:update');
        $domainNodes = $xpath->query('//epp:command/epp:update/domain:update');

        self::assertNotFalse($updateNodes);
        self::assertNotFalse($domainNodes);
        self::assertSame(1, $updateNodes->length);
        self::assertSame(1, $domainNodes->length);
    }

    public function testContactTypeAttributeInAdd(): void
    {
        $data = new DomainUpdateData(
            name:        'example.com',
            addContacts: [new ContactReference(id: 'adm01', type: ContactType::Admin)],
        );
        $command = new DomainUpdate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('type="admin"', $xml);
        self::assertStringContainsString('adm01', $xml);
    }
}
