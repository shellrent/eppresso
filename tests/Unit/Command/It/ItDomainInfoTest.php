<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\It;

use Eppresso\Command\It\ItDomainInfo;
use Eppresso\Xml\Namespace\ItNamespaces;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

/**
 * Registro.it domain info, Technical Guidelines v4.0 §4.2.2.
 */
final class ItDomainInfoTest extends TestCase
{
    private static function xpath(ItDomainInfo $command): \DOMXPath
    {
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()));
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('domain', RfcNamespaces::DOMAIN);
        $xpath->registerNamespace('extdom', ItNamespaces::EXTDOM);

        return $xpath;
    }

    public function testWithoutRegistrantThereIsNoExtension(): void
    {
        $xpath = self::xpath(new ItDomainInfo('esempio.it'));

        self::assertSame('esempio.it', $xpath->evaluate('string(//domain:info/domain:name[@hosts="all"])'));
        self::assertSame(0.0, $xpath->evaluate('count(//domain:authInfo)'));
        self::assertSame(0.0, $xpath->evaluate('count(//epp:extension)'));
    }

    public function testWithRegistrantSendsInfContactsRegistrant(): void
    {
        $xpath = self::xpath(new ItDomainInfo('esempio.it', '22fooBAR', withRegistrant: true));

        self::assertSame('22fooBAR', $xpath->evaluate('string(//domain:authInfo/domain:pw)'));
        self::assertSame('registrant', $xpath->evaluate('string(//epp:extension/extdom:infContacts/@op)'));
    }

    public function testRegistrantRequiresTheAuthInfo(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('authInfo');

        new ItDomainInfo('esempio.it', withRegistrant: true);
    }

    public function testIsRetrySafe(): void
    {
        self::assertTrue((new ItDomainInfo('esempio.it'))->isRetrySafe());
    }
}
