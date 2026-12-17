<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Contact;

use Eppresso\Command\Contact\ContactInfo;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class ContactInfoTest extends TestCase
{
    public function testXmlContainsContactId(): void
    {
        $command = new ContactInfo('sh8013');
        self::assertStringContainsString('sh8013', $command->toXml());
    }

    public function testXmlContainsContactNamespace(): void
    {
        $command = new ContactInfo('sh8013');
        self::assertStringContainsString(RfcNamespaces::CONTACT, $command->toXml());
    }

    public function testXmlContainsClTRID(): void
    {
        $command = new ContactInfo('sh8013');
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }

    public function testXmlIsValidDomDocument(): void
    {
        $command = new ContactInfo('sh8013');
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()));
    }

    public function testXmlWithAuthInfo(): void
    {
        $command = new ContactInfo('sh8013', authInfo: '2fooBAR');
        $xml = $command->toXml();

        self::assertStringContainsString('2fooBAR', $xml);
        self::assertStringContainsString('contact:authInfo', $xml);
    }

    public function testXmlWithoutAuthInfoHasNoAuthInfoElement(): void
    {
        $command = new ContactInfo('sh8013');
        self::assertStringNotContainsString('authInfo', $command->toXml());
    }

    public function testXmlStructure(): void
    {
        $command = new ContactInfo('sh8013');
        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('contact', RfcNamespaces::CONTACT);

        $infoNodes = $xpath->query('//epp:command/epp:info/contact:info/contact:id');
        self::assertNotFalse($infoNodes);
        self::assertSame(1, $infoNodes->length);
    }
}
