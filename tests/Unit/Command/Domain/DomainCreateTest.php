<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Domain;

use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\DomainCreate;
use Eppresso\Enum\HostAddressType;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Model\HostAddress;
use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class DomainCreateTest extends TestCase
{
    private function makeBasicData(): DomainCreateData
    {
        return new DomainCreateData(
            name:       'example.com',
            period:     new Period(value: 1, unit: PeriodUnit::Year),
            nameservers: ['ns1.example.com', 'ns2.example.com'],
            registrant: 'jd1234',
            adminContact: 'sh8013',
            techContact:  'sh8013',
            authInfo:   '2fooBAR',
        );
    }

    public function testXmlIsValidDomDocument(): void
    {
        $command = new DomainCreate($this->makeBasicData());
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()), 'toXml() must produce valid XML');
    }

    public function testXmlContainsDomainName(): void
    {
        $command = new DomainCreate($this->makeBasicData());
        self::assertStringContainsString('example.com', $command->toXml());
    }

    public function testXmlContainsPeriodWithUnit(): void
    {
        $command = new DomainCreate($this->makeBasicData());
        $xml = $command->toXml();
        self::assertStringContainsString('unit="y"', $xml);
        self::assertStringContainsString('>1<', $xml);
    }

    public function testXmlContainsRegistrant(): void
    {
        $command = new DomainCreate($this->makeBasicData());
        self::assertStringContainsString('domain:registrant', $command->toXml());
        self::assertStringContainsString('jd1234', $command->toXml());
    }

    public function testXmlContainsAdminContact(): void
    {
        $command = new DomainCreate($this->makeBasicData());
        $xml = $command->toXml();
        self::assertStringContainsString('type="admin"', $xml);
        self::assertStringContainsString('sh8013', $xml);
    }

    public function testXmlContainsAuthInfo(): void
    {
        $command = new DomainCreate($this->makeBasicData());
        self::assertStringContainsString('domain:authInfo', $command->toXml());
        self::assertStringContainsString('2fooBAR', $command->toXml());
    }

    public function testXmlContainsClTRID(): void
    {
        $command = new DomainCreate($this->makeBasicData());
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }

    public function testStringNameserversProduceHostObj(): void
    {
        $command = new DomainCreate($this->makeBasicData());
        $xml = $command->toXml();
        self::assertStringContainsString('domain:hostObj', $xml);
        self::assertStringContainsString('ns1.example.com', $xml);
        self::assertStringNotContainsString('domain:hostAttr', $xml);
    }

    public function testNameserverObjectProducesHostAttr(): void
    {
        $data = new DomainCreateData(
            name:       'example.com',
            period:     new Period(value: 1, unit: PeriodUnit::Year),
            nameservers: [
                new Nameserver(
                    hostName: 'ns1.example.com',
                    addresses: [
                        new HostAddress(address: '192.0.2.1', type: HostAddressType::V4),
                        new HostAddress(address: '2001:db8::1', type: HostAddressType::V6),
                    ],
                ),
            ],
            registrant: 'jd1234',
        );

        $command = new DomainCreate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('domain:hostAttr', $xml);
        self::assertStringContainsString('domain:hostName', $xml);
        self::assertStringContainsString('domain:hostAddr', $xml);
        self::assertStringContainsString('ip="v4"', $xml);
        self::assertStringContainsString('ip="v6"', $xml);
        self::assertStringContainsString('192.0.2.1', $xml);
        self::assertStringContainsString('2001:db8::1', $xml);
        self::assertStringNotContainsString('domain:hostObj', $xml);
    }

    public function testNullContactsAreAbsentFromXml(): void
    {
        $data = new DomainCreateData(
            name:       'example.com',
            period:     new Period(value: 1, unit: PeriodUnit::Year),
            nameservers: ['ns1.example.com'],
            registrant: 'jd1234',
            // adminContact, techContact, billingContact all null
        );

        $command = new DomainCreate($data);
        $xml = $command->toXml();

        self::assertStringNotContainsString('type="admin"', $xml);
        self::assertStringNotContainsString('type="tech"', $xml);
        self::assertStringNotContainsString('type="billing"', $xml);
    }

    public function testAuthInfoIsAlwaysSentAndEmptyByDefault(): void
    {
        $data = new DomainCreateData(
            name:        'example.com',
            period:      new Period(value: 1, unit: PeriodUnit::Year),
            nameservers: ['ns1.example.com'],
            registrant:  'jd1234',
        );

        $xml = (new DomainCreate($data))->toXml();

        self::assertStringContainsString('<domain:authInfo><domain:pw/></domain:authInfo>', $xml);
    }

    public function testXmlContainsDomainNamespace(): void
    {
        $command = new DomainCreate($this->makeBasicData());
        self::assertStringContainsString(RfcNamespaces::DOMAIN, $command->toXml());
    }

    public function testXmlStructure(): void
    {
        $command = new DomainCreate($this->makeBasicData());
        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('domain', RfcNamespaces::DOMAIN);

        $createNodes = $xpath->query('//epp:epp/epp:command/epp:create');
        $domainNodes = $xpath->query('//epp:command/epp:create/domain:create');

        self::assertNotFalse($createNodes);
        self::assertNotFalse($domainNodes);
        self::assertSame(1, $createNodes->length);
        self::assertSame(1, $domainNodes->length);
    }

    public function testMixedNameservers(): void
    {
        $data = new DomainCreateData(
            name:       'example.com',
            period:     new Period(value: 2, unit: PeriodUnit::Year),
            nameservers: [
                new Nameserver(
                    hostName: 'ns1.example.com',
                    addresses: [new HostAddress(address: '192.0.2.1', type: HostAddressType::V4)],
                ),
                'ns2.example.net',
            ],
            registrant: 'jd1234',
        );

        $command = new DomainCreate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('domain:hostAttr', $xml);
        self::assertStringContainsString('domain:hostObj', $xml);
        self::assertStringContainsString('ns2.example.net', $xml);
    }
}
