<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Session;

use Eppresso\Command\Session\Logout;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class LogoutTest extends TestCase
{
    public function testXmlIsValidDomDocument(): void
    {
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML((new Logout())->toXml()));
    }

    public function testXmlContainsLogoutElement(): void
    {
        $xml = (new Logout())->toXml();
        self::assertStringContainsString('<logout/>', $xml);
    }

    public function testXmlContainsClTRID(): void
    {
        $command = new Logout();
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }

    public function testXmlStructure(): void
    {
        $command = new Logout();
        $dom     = new \DOMDocument();
        $dom->loadXML($command->toXml());
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);

        $logoutNodes = $xpath->query('//epp:epp/epp:command/epp:logout');
        self::assertNotFalse($logoutNodes);
        self::assertSame(1, $logoutNodes->length);
    }
}
