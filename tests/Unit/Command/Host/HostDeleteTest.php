<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Host;

use Eppresso\Command\Host\HostDelete;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class HostDeleteTest extends TestCase
{
    public function testXmlIsValidDomDocument(): void
    {
        $command = new HostDelete('ns1.example.com');
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()), 'toXml() must produce valid XML');
    }

    public function testXmlContainsHostName(): void
    {
        $command = new HostDelete('ns1.example.com');
        $xml = $command->toXml();
        self::assertStringContainsString('host:name', $xml);
        self::assertStringContainsString('ns1.example.com', $xml);
    }

    public function testXmlContainsDeleteElement(): void
    {
        $command = new HostDelete('ns1.example.com');
        self::assertStringContainsString('host:delete', $command->toXml());
    }

    public function testXmlContainsClTRID(): void
    {
        $command = new HostDelete('ns1.example.com');
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }

    public function testXmlStructure(): void
    {
        $command = new HostDelete('ns1.example.com');
        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('host', RfcNamespaces::HOST);

        $deleteNodes = $xpath->query('//epp:epp/epp:command/epp:delete');
        $nameNodes   = $xpath->query('//host:delete/host:name');

        self::assertNotFalse($deleteNodes);
        self::assertNotFalse($nameNodes);
        self::assertSame(1, $deleteNodes->length);
        self::assertSame(1, $nameNodes->length);

        $nameNode = $nameNodes->item(0);
        self::assertInstanceOf(\DOMElement::class, $nameNode);
        self::assertSame('ns1.example.com', trim($nameNode->textContent));
    }
}
