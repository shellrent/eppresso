<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Host;

use Eppresso\Command\Host\Dto\HostCreateData;
use Eppresso\Command\Host\HostCreate;
use Eppresso\Enum\HostAddressType;
use Eppresso\Model\HostAddress;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class HostCreateTest extends TestCase
{
    public function testXmlIsValidDomDocument(): void
    {
        $data = new HostCreateData(name: 'ns1.example.com');
        $command = new HostCreate($data);
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()), 'toXml() must produce valid XML');
    }

    public function testXmlContainsHostName(): void
    {
        $data = new HostCreateData(name: 'ns1.example.com');
        $command = new HostCreate($data);
        $xml = $command->toXml();
        self::assertStringContainsString('host:name', $xml);
        self::assertStringContainsString('ns1.example.com', $xml);
    }

    public function testXmlWithAddressesContainsAddrTags(): void
    {
        $data = new HostCreateData(
            name:      'ns1.example.com',
            addresses: [
                new HostAddress(address: '192.0.2.1', type: HostAddressType::V4),
                new HostAddress(address: '1080:0:0:0:8:800:200C:417A', type: HostAddressType::V6),
            ],
        );
        $command = new HostCreate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('host:addr', $xml);
        self::assertStringContainsString('ip="v4"', $xml);
        self::assertStringContainsString('ip="v6"', $xml);
        self::assertStringContainsString('192.0.2.1', $xml);
        self::assertStringContainsString('1080:0:0:0:8:800:200C:417A', $xml);
    }

    public function testXmlWithoutAddressesHasNoAddrTags(): void
    {
        $data = new HostCreateData(name: 'ns1.external.example');
        $command = new HostCreate($data);
        self::assertStringNotContainsString('host:addr', $command->toXml());
    }

    public function testXmlContainsClTRID(): void
    {
        $data = new HostCreateData(name: 'ns1.example.com');
        $command = new HostCreate($data);
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }

    public function testXmlContainsHostNamespace(): void
    {
        $data = new HostCreateData(name: 'ns1.example.com');
        $command = new HostCreate($data);
        self::assertStringContainsString(RfcNamespaces::HOST, $command->toXml());
    }

    public function testXmlStructure(): void
    {
        $data = new HostCreateData(name: 'ns1.example.com');
        $command = new HostCreate($data);
        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('host', RfcNamespaces::HOST);

        $createNodes = $xpath->query('//epp:epp/epp:command/epp:create');
        $hostNodes   = $xpath->query('//epp:command/epp:create/host:create');

        self::assertNotFalse($createNodes);
        self::assertNotFalse($hostNodes);
        self::assertSame(1, $createNodes->length);
        self::assertSame(1, $hostNodes->length);
    }
}
