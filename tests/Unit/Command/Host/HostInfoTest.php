<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Host;

use Eppresso\Command\Host\HostInfo;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class HostInfoTest extends TestCase
{
    public function testXmlContainsHostName(): void
    {
        $command = new HostInfo('ns1.example.com');
        self::assertStringContainsString('ns1.example.com', $command->toXml());
    }

    public function testXmlContainsHostNamespace(): void
    {
        $command = new HostInfo('ns1.example.com');
        self::assertStringContainsString(RfcNamespaces::HOST, $command->toXml());
    }

    public function testXmlContainsClTRID(): void
    {
        $command = new HostInfo('ns1.example.com');
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }

    public function testXmlIsValidDomDocument(): void
    {
        $command = new HostInfo('ns1.example.com');
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()));
    }

    public function testXmlStructure(): void
    {
        $command = new HostInfo('ns1.example.com');
        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('host', RfcNamespaces::HOST);

        $infoNodes = $xpath->query('//epp:command/epp:info/host:info/host:name');
        self::assertNotFalse($infoNodes);
        self::assertSame(1, $infoNodes->length);

        $nameNodes = $xpath->query('//host:name');
        self::assertNotFalse($nameNodes);
        $nameNode = $nameNodes->item(0);
        self::assertInstanceOf(\DOMElement::class, $nameNode);
        self::assertSame('ns1.example.com', trim($nameNode->textContent));
    }
}
