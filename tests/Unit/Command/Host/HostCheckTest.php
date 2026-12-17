<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Host;

use Eppresso\Command\Host\HostCheck;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class HostCheckTest extends TestCase
{
    public function testXmlContainsHostNamespace(): void
    {
        $command = new HostCheck(['ns1.example.com']);
        self::assertStringContainsString(RfcNamespaces::HOST, $command->toXml());
    }

    public function testXmlContainsAllNames(): void
    {
        $command = new HostCheck(['ns1.example.com', 'ns2.example.com', 'ns3.example.com']);
        $xml = $command->toXml();

        self::assertStringContainsString('ns1.example.com', $xml);
        self::assertStringContainsString('ns2.example.com', $xml);
        self::assertStringContainsString('ns3.example.com', $xml);
    }

    public function testXmlContainsClTRID(): void
    {
        $command = new HostCheck(['ns1.example.com']);
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
        self::assertNotEmpty($command->getClTRID());
    }

    public function testXmlIsValidDomDocument(): void
    {
        $command = new HostCheck(['ns1.example.com', 'ns2.example.com']);
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()));
    }

    public function testXmlStructure(): void
    {
        $command = new HostCheck(['ns1.example.com']);
        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('host', RfcNamespaces::HOST);

        $checkNodes = $xpath->query('//epp:command/epp:check/host:check');
        $nameNodes  = $xpath->query('//host:check/host:name');

        self::assertNotFalse($checkNodes);
        self::assertNotFalse($nameNodes);
        self::assertSame(1, $checkNodes->length);
        self::assertSame(1, $nameNodes->length);
    }
}
