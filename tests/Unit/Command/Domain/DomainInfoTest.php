<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Domain;

use Eppresso\Command\Domain\DomainInfo;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class DomainInfoTest extends TestCase
{
    public function testXmlContainsDomainName(): void
    {
        $command = new DomainInfo('example.com');
        self::assertStringContainsString('example.com', $command->toXml());
    }

    public function testXmlContainsDomainNamespace(): void
    {
        $command = new DomainInfo('example.com');
        self::assertStringContainsString(RfcNamespaces::DOMAIN, $command->toXml());
    }

    public function testXmlContainsClTRID(): void
    {
        $command = new DomainInfo('example.com');
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }

    public function testXmlIsValidDomDocument(): void
    {
        $command = new DomainInfo('example.com');
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()));
    }

    public function testXmlWithAuthInfo(): void
    {
        $command = new DomainInfo('example.com', authInfo: 'secret123');
        $xml = $command->toXml();

        self::assertStringContainsString('secret123', $xml);
        self::assertStringContainsString('domain:authInfo', $xml);
    }

    public function testXmlWithAuthInfoAndRoid(): void
    {
        $command = new DomainInfo('example.com', authInfo: 'secret123', roid: 'JD1234-REP');
        self::assertStringContainsString('JD1234-REP', $command->toXml());
    }

    public function testXmlWithoutAuthInfoHasNoAuthInfoElement(): void
    {
        $command = new DomainInfo('example.com');
        self::assertStringNotContainsString('authInfo', $command->toXml());
    }

    public function testXmlStructure(): void
    {
        $command = new DomainInfo('example.com');
        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('domain', RfcNamespaces::DOMAIN);

        $infoNodes = $xpath->query('//epp:command/epp:info/domain:info/domain:name');
        self::assertNotFalse($infoNodes);
        self::assertSame(1, $infoNodes->length);

        $nameNodes = $xpath->query('//domain:name');
        self::assertNotFalse($nameNodes);
        $nameNode = $nameNodes->item(0);
        self::assertInstanceOf(\DOMElement::class, $nameNode);
        self::assertSame('all', $nameNode->getAttribute('hosts'));
    }
}
