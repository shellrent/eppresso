<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Session;

use Eppresso\Command\Session\Hello;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class HelloTest extends TestCase
{
    public function testXmlIsValidDomDocument(): void
    {
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML((new Hello())->toXml()), 'toXml() must produce valid XML');
    }

    public function testXmlContainsHelloElement(): void
    {
        $xml = (new Hello())->toXml();
        self::assertStringContainsString('<hello/>', $xml);
    }

    public function testXmlDoesNotContainCommandElement(): void
    {
        $xml = (new Hello())->toXml();
        self::assertStringNotContainsString('<command>', $xml);
        self::assertStringNotContainsString('clTRID', $xml);
    }

    public function testXmlStructure(): void
    {
        $dom = new \DOMDocument();
        $dom->loadXML((new Hello())->toXml());
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);

        $helloNodes = $xpath->query('//epp:epp/epp:hello');
        self::assertNotFalse($helloNodes);
        self::assertSame(1, $helloNodes->length);
    }
}
