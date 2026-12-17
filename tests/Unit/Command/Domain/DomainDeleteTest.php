<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Domain;

use Eppresso\Command\Domain\DomainDelete;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class DomainDeleteTest extends TestCase
{
    public function testXmlIsValidDomDocument(): void
    {
        $command = new DomainDelete('example.com');
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()), 'toXml() must produce valid XML');
    }

    public function testXmlContainsDomainName(): void
    {
        $command = new DomainDelete('example.com');
        self::assertStringContainsString('example.com', $command->toXml());
    }

    public function testXmlContainsDeleteElement(): void
    {
        $command = new DomainDelete('example.com');
        self::assertStringContainsString('domain:delete', $command->toXml());
    }

    public function testXmlContainsClTRID(): void
    {
        $command = new DomainDelete('example.com');
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }

    public function testXmlStructure(): void
    {
        $command = new DomainDelete('example.com');
        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('domain', RfcNamespaces::DOMAIN);

        $deleteNodes = $xpath->query('//epp:epp/epp:command/epp:delete');
        $nameNodes   = $xpath->query('//domain:delete/domain:name');

        self::assertNotFalse($deleteNodes);
        self::assertNotFalse($nameNodes);
        self::assertSame(1, $deleteNodes->length);
        self::assertSame(1, $nameNodes->length);

        $nameNode = $nameNodes->item(0);
        self::assertInstanceOf(\DOMElement::class, $nameNode);
        self::assertSame('example.com', trim($nameNode->textContent));
    }
}
