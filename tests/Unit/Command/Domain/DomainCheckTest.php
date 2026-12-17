<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Domain;

use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class DomainCheckTest extends TestCase
{
    public function testXmlContainsDomainNamespace(): void
    {
        $command = new DomainCheck(['example.com']);
        self::assertStringContainsString(RfcNamespaces::DOMAIN, $command->toXml());
    }

    public function testXmlContainsAllNames(): void
    {
        $command = new DomainCheck(['example.com', 'example.net', 'example.org']);
        $xml = $command->toXml();

        self::assertStringContainsString('example.com', $xml);
        self::assertStringContainsString('example.net', $xml);
        self::assertStringContainsString('example.org', $xml);
    }

    public function testXmlContainsClTRID(): void
    {
        $command = new DomainCheck(['example.com']);
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
        self::assertNotEmpty($command->getClTRID());
    }

    public function testXmlIsValidDomDocument(): void
    {
        $command = new DomainCheck(['example.com', 'example.net']);
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()), 'toXml() must produce valid XML');
    }

    public function testXmlStructure(): void
    {
        $command = new DomainCheck(['example.com']);
        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('domain', RfcNamespaces::DOMAIN);

        $checkNodes  = $xpath->query('//epp:epp/epp:command/epp:check');
        $domainNodes = $xpath->query('//epp:command/epp:check/domain:check');
        $nameNodes   = $xpath->query('//domain:check/domain:name');

        self::assertNotFalse($checkNodes);
        self::assertNotFalse($domainNodes);
        self::assertNotFalse($nameNodes);
        self::assertSame(1, $checkNodes->length);
        self::assertSame(1, $domainNodes->length);
        self::assertSame(1, $nameNodes->length);
    }
}
