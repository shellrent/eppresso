<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Contact;

use Eppresso\Command\Contact\ContactUpdate;
use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Enum\ContactStatus;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Model\Disclose;
use Eppresso\Model\PostalInfo;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class ContactUpdateTest extends TestCase
{
    public function testXmlIsValidDomDocument(): void
    {
        $data = new ContactUpdateData(id: 'sh8013', newEmail: 'new@example.com');
        $command = new ContactUpdate($data);
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()), 'toXml() must produce valid XML');
    }

    public function testChgOnlyOmitsAddAndRem(): void
    {
        $data = new ContactUpdateData(id: 'sh8013', newEmail: 'new@example.com');
        $command = new ContactUpdate($data);
        $xml = $command->toXml();

        self::assertStringNotContainsString('contact:add', $xml);
        self::assertStringNotContainsString('contact:rem', $xml);
        self::assertStringContainsString('contact:chg', $xml);
        self::assertStringContainsString('contact:email', $xml);
        self::assertStringContainsString('new@example.com', $xml);
    }

    public function testAddStatusBlock(): void
    {
        $data = new ContactUpdateData(
            id:          'sh8013',
            addStatuses: [ContactStatus::ClientDeleteProhibited],
        );
        $command = new ContactUpdate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('contact:add', $xml);
        self::assertStringContainsString('clientDeleteProhibited', $xml);
        self::assertStringNotContainsString('contact:rem', $xml);
        self::assertStringNotContainsString('contact:chg', $xml);
    }

    public function testRemStatusBlock(): void
    {
        $data = new ContactUpdateData(
            id:          'sh8013',
            remStatuses: [ContactStatus::ClientUpdateProhibited],
        );
        $command = new ContactUpdate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('contact:rem', $xml);
        self::assertStringContainsString('clientUpdateProhibited', $xml);
        self::assertStringNotContainsString('contact:add', $xml);
        self::assertStringNotContainsString('contact:chg', $xml);
    }

    public function testFullUpdateHasAllThreeBlocks(): void
    {
        $pi = new PostalInfo(
            type: PostalInfoType::Int,
            name: 'John Doe',
            org:  null,
            addr: new Address(street: ['123 St'], city: 'Dulles', sp: 'VA', pc: '20166', cc: 'US'),
        );
        $data = new ContactUpdateData(
            id:            'sh8013',
            addStatuses:   [ContactStatus::ClientDeleteProhibited],
            remStatuses:   [ContactStatus::ClientUpdateProhibited],
            newPostalInfo: [$pi],
            newEmail:      'jdoe2@example.com',
            newAuthInfo:   'newPassword',
        );
        $command = new ContactUpdate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('contact:add', $xml);
        self::assertStringContainsString('contact:rem', $xml);
        self::assertStringContainsString('contact:chg', $xml);
    }

    public function testDiscloseInChg(): void
    {
        $data = new ContactUpdateData(
            id:          'sh8013',
            newDisclose: new Disclose(flag: true, email: true),
        );
        $command = new ContactUpdate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('contact:disclose', $xml);
        self::assertStringContainsString('flag="1"', $xml);
    }

    public function testAllFieldsEmptyThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ContactUpdate(new ContactUpdateData(id: 'sh8013'));
    }

    public function testXmlContainsClTRID(): void
    {
        $data = new ContactUpdateData(id: 'sh8013', newEmail: 'new@example.com');
        $command = new ContactUpdate($data);
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }

    public function testXmlStructure(): void
    {
        $data = new ContactUpdateData(id: 'sh8013', newEmail: 'new@example.com');
        $command = new ContactUpdate($data);
        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('contact', RfcNamespaces::CONTACT);

        $updateNodes  = $xpath->query('//epp:epp/epp:command/epp:update');
        $contactNodes = $xpath->query('//epp:command/epp:update/contact:update');

        self::assertNotFalse($updateNodes);
        self::assertNotFalse($contactNodes);
        self::assertSame(1, $updateNodes->length);
        self::assertSame(1, $contactNodes->length);
    }
}
