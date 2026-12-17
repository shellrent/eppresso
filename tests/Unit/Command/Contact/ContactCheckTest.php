<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Contact;

use Eppresso\Command\Contact\ContactCheck;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class ContactCheckTest extends TestCase
{
    public function testXmlContainsContactNamespace(): void
    {
        $command = new ContactCheck(['sh8013']);
        self::assertStringContainsString(RfcNamespaces::CONTACT, $command->toXml());
    }

    public function testXmlContainsAllIds(): void
    {
        $command = new ContactCheck(['sh8013', 'sah8013', '8013sah']);
        $xml = $command->toXml();

        self::assertStringContainsString('sh8013', $xml);
        self::assertStringContainsString('sah8013', $xml);
        self::assertStringContainsString('8013sah', $xml);
    }

    public function testXmlContainsClTRID(): void
    {
        $command = new ContactCheck(['sh8013']);
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
        self::assertNotEmpty($command->getClTRID());
    }

    public function testXmlIsValidDomDocument(): void
    {
        $command = new ContactCheck(['sh8013', 'sah8013']);
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()));
    }

    public function testXmlStructure(): void
    {
        $command = new ContactCheck(['sh8013']);
        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('contact', RfcNamespaces::CONTACT);

        $checkNodes = $xpath->query('//epp:command/epp:check/contact:check');
        $idNodes    = $xpath->query('//contact:check/contact:id');

        self::assertNotFalse($checkNodes);
        self::assertNotFalse($idNodes);
        self::assertSame(1, $checkNodes->length);
        self::assertSame(1, $idNodes->length);
    }
}
