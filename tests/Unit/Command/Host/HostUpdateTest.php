<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Host;

use Eppresso\Command\Host\Dto\HostUpdateData;
use Eppresso\Command\Host\HostUpdate;
use Eppresso\Enum\HostAddressType;
use Eppresso\Enum\HostStatus;
use Eppresso\Model\HostAddress;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class HostUpdateTest extends TestCase
{
    public function testXmlIsValidDomDocument(): void
    {
        $data = new HostUpdateData(name: 'ns1.example.com', newName: 'ns2.example.com');
        $command = new HostUpdate($data);
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()), 'toXml() must produce valid XML');
    }

    public function testRenameProducesChgBlock(): void
    {
        $data = new HostUpdateData(name: 'ns1.example.com', newName: 'ns2.example.com');
        $command = new HostUpdate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('host:chg', $xml);
        self::assertStringContainsString('ns2.example.com', $xml);
        self::assertStringNotContainsString('host:add', $xml);
        self::assertStringNotContainsString('host:rem', $xml);
    }

    public function testAddAddressesAndStatuses(): void
    {
        $data = new HostUpdateData(
            name:         'ns1.example.com',
            addAddresses: [new HostAddress(address: '192.0.2.22', type: HostAddressType::V4)],
            addStatuses:  [HostStatus::ClientUpdateProhibited],
        );
        $command = new HostUpdate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('host:add', $xml);
        self::assertStringContainsString('192.0.2.22', $xml);
        self::assertStringContainsString('ip="v4"', $xml);
        self::assertStringContainsString('clientUpdateProhibited', $xml);
        self::assertStringNotContainsString('host:rem', $xml);
        self::assertStringNotContainsString('host:chg', $xml);
    }

    public function testRemAddressesAndStatuses(): void
    {
        $data = new HostUpdateData(
            name:         'ns1.example.com',
            remAddresses: [new HostAddress(address: '192.0.2.1', type: HostAddressType::V4)],
            remStatuses:  [HostStatus::ClientDeleteProhibited],
        );
        $command = new HostUpdate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('host:rem', $xml);
        self::assertStringContainsString('192.0.2.1', $xml);
        self::assertStringContainsString('clientDeleteProhibited', $xml);
        // Use 'host:add>' to avoid false matches on 'host:addr'
        self::assertStringNotContainsString('host:add>', $xml);
        self::assertStringNotContainsString('host:chg', $xml);
    }

    public function testFullUpdateHasAllThreeBlocks(): void
    {
        $data = new HostUpdateData(
            name:         'ns1.example.com',
            addAddresses: [new HostAddress(address: '192.0.2.22', type: HostAddressType::V4)],
            addStatuses:  [HostStatus::ClientUpdateProhibited],
            remAddresses: [new HostAddress(address: '192.0.2.1', type: HostAddressType::V4)],
            remStatuses:  [HostStatus::ClientDeleteProhibited],
            newName:      'ns2.example.com',
        );
        $command = new HostUpdate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('host:add', $xml);
        self::assertStringContainsString('host:rem', $xml);
        self::assertStringContainsString('host:chg', $xml);
    }

    public function testAllBlocksEmptyThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new HostUpdate(new HostUpdateData(name: 'ns1.example.com'));
    }

    public function testXmlContainsClTRID(): void
    {
        $data = new HostUpdateData(name: 'ns1.example.com', newName: 'ns2.example.com');
        $command = new HostUpdate($data);
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }

    public function testXmlStructure(): void
    {
        $data = new HostUpdateData(name: 'ns1.example.com', newName: 'ns2.example.com');
        $command = new HostUpdate($data);
        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('host', RfcNamespaces::HOST);

        $updateNodes = $xpath->query('//epp:epp/epp:command/epp:update');
        $hostNodes   = $xpath->query('//epp:command/epp:update/host:update');

        self::assertNotFalse($updateNodes);
        self::assertNotFalse($hostNodes);
        self::assertSame(1, $updateNodes->length);
        self::assertSame(1, $hostNodes->length);
    }
}
