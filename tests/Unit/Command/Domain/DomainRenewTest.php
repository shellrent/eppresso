<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Domain;

use Eppresso\Command\Domain\Dto\DomainRenewData;
use Eppresso\Command\Domain\DomainRenew;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Model\Period;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class DomainRenewTest extends TestCase
{
    private function makeData(): DomainRenewData
    {
        return new DomainRenewData(
            name:              'example.com',
            currentExpiryDate: new \DateTimeImmutable('2000-04-03'),
            period:            new Period(value: 5, unit: PeriodUnit::Year),
        );
    }

    public function testXmlIsValidDomDocument(): void
    {
        $command = new DomainRenew($this->makeData());
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()), 'toXml() must produce valid XML');
    }

    public function testXmlContainsDomainName(): void
    {
        $command = new DomainRenew($this->makeData());
        self::assertStringContainsString('example.com', $command->toXml());
    }

    public function testCurExpDateIsSerializedAsDateOnly(): void
    {
        $command = new DomainRenew($this->makeData());
        $xml = $command->toXml();
        // Must be Y-m-d format only, no time component
        self::assertStringContainsString('2000-04-03', $xml);
        self::assertStringNotContainsString('2000-04-03T', $xml);
    }

    public function testXmlContainsPeriodWithYearUnit(): void
    {
        $command = new DomainRenew($this->makeData());
        $xml = $command->toXml();
        self::assertStringContainsString('unit="y"', $xml);
        self::assertStringContainsString('>5<', $xml);
    }

    public function testXmlContainsClTRID(): void
    {
        $command = new DomainRenew($this->makeData());
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }

    public function testXmlStructure(): void
    {
        $command = new DomainRenew($this->makeData());
        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('domain', RfcNamespaces::DOMAIN);

        $renewNodes      = $xpath->query('//epp:epp/epp:command/epp:renew');
        $domainNodes     = $xpath->query('//epp:command/epp:renew/domain:renew');
        $curExpDateNodes = $xpath->query('//domain:renew/domain:curExpDate');
        $periodNodes     = $xpath->query('//domain:renew/domain:period');

        self::assertNotFalse($renewNodes);
        self::assertNotFalse($domainNodes);
        self::assertNotFalse($curExpDateNodes);
        self::assertNotFalse($periodNodes);
        self::assertSame(1, $renewNodes->length);
        self::assertSame(1, $domainNodes->length);
        self::assertSame(1, $curExpDateNodes->length);
        self::assertSame(1, $periodNodes->length);
    }

    public function testMonthPeriodUnit(): void
    {
        $data = new DomainRenewData(
            name:              'example.com',
            currentExpiryDate: new \DateTimeImmutable('2000-04-03'),
            period:            new Period(value: 3, unit: PeriodUnit::Month),
        );
        $command = new DomainRenew($data);
        $xml = $command->toXml();
        self::assertStringContainsString('unit="m"', $xml);
    }
}
