<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Contact;

use Eppresso\Command\Contact\ContactDelete;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class ContactDeleteTest extends TestCase
{
    public function testXmlIsValidDomDocument(): void
    {
        $command = new ContactDelete('sh8013');
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()), 'toXml() must produce valid XML');
    }

    public function testXmlContainsContactId(): void
    {
        $command = new ContactDelete('sh8013');
        $xml = $command->toXml();
        self::assertStringContainsString('contact:id', $xml);
        self::assertStringContainsString('sh8013', $xml);
    }

    public function testXmlContainsDeleteElement(): void
    {
        $command = new ContactDelete('sh8013');
        self::assertStringContainsString('contact:delete', $command->toXml());
    }

    public function testXmlContainsClTRID(): void
    {
        $command = new ContactDelete('sh8013');
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }

    public function testXmlStructure(): void
    {
        $command = new ContactDelete('sh8013');
        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('contact', RfcNamespaces::CONTACT);

        $deleteNodes = $xpath->query('//epp:epp/epp:command/epp:delete');
        $idNodes     = $xpath->query('//contact:delete/contact:id');

        self::assertNotFalse($deleteNodes);
        self::assertNotFalse($idNodes);
        self::assertSame(1, $deleteNodes->length);
        self::assertSame(1, $idNodes->length);

        $idNode = $idNodes->item(0);
        self::assertInstanceOf(\DOMElement::class, $idNode);
        self::assertSame('sh8013', trim($idNode->textContent));
    }
}
