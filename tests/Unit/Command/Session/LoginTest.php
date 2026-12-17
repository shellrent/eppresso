<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Session;

use Eppresso\Command\Session\Dto\LoginData;
use Eppresso\Command\Session\Login;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class LoginTest extends TestCase
{
    /** @param string[] $extURIs */
    private function makeData(
        string $clID = 'ClientX',
        string $pw = 'foo-BAR2',
        ?string $newPw = null,
        array $extURIs = [],
    ): LoginData {
        return new LoginData(
            clID:    $clID,
            pw:      $pw,
            newPw:   $newPw,
            extURIs: $extURIs,
        );
    }

    public function testXmlIsValidDomDocument(): void
    {
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML((new Login($this->makeData()))->toXml()));
    }

    public function testXmlContainsCredentials(): void
    {
        $xml = (new Login($this->makeData()))->toXml();
        self::assertStringContainsString('ClientX', $xml);
        self::assertStringContainsString('foo-BAR2', $xml);
    }

    public function testXmlContainsDefaultObjURIs(): void
    {
        $xml = (new Login($this->makeData()))->toXml();
        self::assertStringContainsString(RfcNamespaces::DOMAIN, $xml);
        self::assertStringContainsString(RfcNamespaces::CONTACT, $xml);
        self::assertStringContainsString(RfcNamespaces::HOST, $xml);
    }

    public function testXmlWithExtURIsContainsSvcExtension(): void
    {
        $data = $this->makeData(extURIs: ['urn:ietf:params:xml:ns:secDNS-1.1']);
        $xml  = (new Login($data))->toXml();
        self::assertStringContainsString('svcExtension', $xml);
        self::assertStringContainsString('secDNS-1.1', $xml);
    }

    public function testXmlWithoutExtURIsHasNoSvcExtension(): void
    {
        $xml = (new Login($this->makeData()))->toXml();
        self::assertStringNotContainsString('svcExtension', $xml);
    }

    public function testXmlContainsNewPW(): void
    {
        $data = $this->makeData(newPw: 'newSecret99');
        $xml  = (new Login($data))->toXml();
        self::assertStringContainsString('newPW', $xml);
        self::assertStringContainsString('newSecret99', $xml);
    }

    public function testXmlWithoutNewPWOmitsNewPW(): void
    {
        $xml = (new Login($this->makeData()))->toXml();
        self::assertStringNotContainsString('newPW', $xml);
    }

    public function testXmlContainsClTRID(): void
    {
        $command = new Login($this->makeData());
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }

    public function testXmlContainsVersionAndLang(): void
    {
        $xml = (new Login($this->makeData()))->toXml();
        self::assertStringContainsString('1.0', $xml);
        self::assertStringContainsString('<lang>en</lang>', $xml);
    }

    public function testXmlStructure(): void
    {
        $command = new Login($this->makeData());
        $dom     = new \DOMDocument();
        $dom->loadXML($command->toXml());
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);

        $loginNodes = $xpath->query('//epp:epp/epp:command/epp:login');
        self::assertNotFalse($loginNodes);
        self::assertSame(1, $loginNodes->length);
    }
}
