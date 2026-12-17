<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\ItCom;

use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\DomainUpdateData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCheckData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCreateData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainRestoreData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainUpdateData;
use Eppresso\Command\ItCom\ItComDomainCheck;
use Eppresso\Command\ItCom\ItComDomainCreate;
use Eppresso\Command\ItCom\ItComDomainRestore;
use Eppresso\Command\ItCom\ItComDomainUpdate;
use Eppresso\Enum\DomainStatus;
use Eppresso\Enum\FeeCommandName;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Model\Fee\FeeCharge;
use Eppresso\Model\Fee\FeeCheckCommand;
use Eppresso\Model\Period;
use Eppresso\Model\SecDns\DsData;
use Eppresso\Model\SecDns\SecDnsData;
use Eppresso\Model\SecDns\SecDnsUpdateData;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class ItComDomainCommandTest extends TestCase
{
    public function testDomainCheckCanRequestFeeQuote(): void
    {
        $command = new ItComDomainCheck(new ItComDomainCheckData(
            names: ['premium.it.com'],
            feeCommands: [
                new FeeCheckCommand(FeeCommandName::Create, new Period(1)),
            ],
        ));

        $xpath = $this->xpath($command->toXml());

        self::assertSame('premium.it.com', $this->text($xpath, '//domain:check/domain:name'));
        self::assertSame('create', $this->attr($xpath, '//fee:check/fee:command', 'name'));
        self::assertSame('1', $this->text($xpath, '//fee:command/fee:period'));
        self::assertSame('y', $this->attr($xpath, '//fee:command/fee:period', 'unit'));
    }

    public function testDomainCreateCanIncludeSecDnsAndFee(): void
    {
        $command = new ItComDomainCreate(new ItComDomainCreateData(
            base: new DomainCreateData(
                name: 'premium.it.com',
                period: new Period(1),
                nameservers: ['ns1.example.net', 'ns2.example.net'],
                registrant: 'REG-1',
                adminContact: 'ADM-1',
                techContact: 'TEC-1',
                billingContact: 'BIL-1',
                authInfo: 'secret',
            ),
            secDns: new SecDnsData(
                dsData: [new DsData(keyTag: 12345, alg: 3, digestType: 1, digest: '49FD46E6C4B45C55D4AC')],
                maxSigLife: 604800,
            ),
            fee: new FeeCharge(amount: '500.00', currency: 'USD'),
        ));

        $xpath = $this->xpath($command->toXml());

        self::assertSame('premium.it.com', $this->text($xpath, '//domain:create/domain:name'));
        self::assertSame('604800', $this->text($xpath, '//secDNS:create/secDNS:maxSigLife'));
        self::assertSame('12345', $this->text($xpath, '//secDNS:create/secDNS:dsData/secDNS:keyTag'));
        self::assertSame('USD', $this->text($xpath, '//fee:create/fee:currency'));
        self::assertSame('500.00', $this->text($xpath, '//fee:create/fee:fee'));
    }

    public function testDomainUpdateCanContainOnlySecDnsChanges(): void
    {
        $command = new ItComDomainUpdate(new ItComDomainUpdateData(
            base: new DomainUpdateData(name: 'signed.it.com'),
            secDns: new SecDnsUpdateData(
                addDsData: [new DsData(keyTag: 12346, alg: 3, digestType: 1, digest: '38EC35D5B3A34B33C99B')],
                removeAll: false,
                maxSigLife: 604800,
            ),
        ));

        $xpath = $this->xpath($command->toXml());

        self::assertSame('signed.it.com', $this->text($xpath, '//domain:update/domain:name'));
        self::assertSame('12346', $this->text($xpath, '//secDNS:update/secDNS:add/secDNS:dsData/secDNS:keyTag'));
        self::assertSame('604800', $this->text($xpath, '//secDNS:update/secDNS:chg/secDNS:maxSigLife'));
    }

    public function testDomainUpdateSerializesStandardAndSecDnsChanges(): void
    {
        $command = new ItComDomainUpdate(new ItComDomainUpdateData(
            base: new DomainUpdateData(
                name: 'signed.it.com',
                addStatuses: [DomainStatus::ClientHold],
            ),
            secDns: new SecDnsUpdateData(removeAll: true),
        ));

        $xpath = $this->xpath($command->toXml());

        self::assertSame('clientHold', $this->attr($xpath, '//domain:update/domain:add/domain:status', 's'));
        self::assertSame('true', $this->text($xpath, '//secDNS:update/secDNS:rem/secDNS:all'));
    }

    public function testDomainRestoreSerializesRgpAndFeeUpdate(): void
    {
        $command = new ItComDomainRestore(new ItComDomainRestoreData(
            name: 'restore.it.com',
            fee: new FeeCharge(amount: '10.00'),
        ));

        $xpath = $this->xpath($command->toXml());

        self::assertSame('restore.it.com', $this->text($xpath, '//domain:update/domain:name'));
        self::assertSame('request', $this->attr($xpath, '//rgp:update/rgp:restore', 'op'));
        self::assertSame('10.00', $this->text($xpath, '//fee:update/fee:fee'));
        self::assertSame(1, $this->countNodes($xpath, '//domain:update/domain:add'));
        self::assertSame(1, $this->countNodes($xpath, '//domain:update/domain:rem'));
        self::assertSame(1, $this->countNodes($xpath, '//domain:update/domain:chg'));
    }

    public function testItComRejectsFeeCheckPeriodsOverTenYears(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('1 to 10 years (1 to 120 months), 121m given');

        new ItComDomainCheckData(
            names: ['premium.it.com'],
            feeCommands: [new FeeCheckCommand(FeeCommandName::Create, new Period(121, PeriodUnit::Month))],
        );
    }

    public function testItComDomainCreateAcceptsNoNameservers(): void
    {
        $data = new ItComDomainCreateData(new DomainCreateData(
            name: 'premium.it.com',
            period: new Period(1),
            nameservers: [],
            registrant: 'REG-1',
        ));

        self::assertStringNotContainsString('domain:ns', (new ItComDomainCreate($data))->toXml());
    }

    private function xpath(string $xml): \DOMXPath
    {
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($xml));

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('domain', RfcNamespaces::DOMAIN);
        $xpath->registerNamespace('fee', RfcNamespaces::FEE);
        $xpath->registerNamespace('secDNS', RfcNamespaces::SEC_DNS);
        $xpath->registerNamespace('rgp', RfcNamespaces::RGP);

        return $xpath;
    }

    private function text(\DOMXPath $xpath, string $query): string
    {
        $nodes = $xpath->query($query);
        if ($nodes === false) {
            return '';
        }

        $node = $nodes->item(0);
        return $node instanceof \DOMElement ? trim($node->textContent) : '';
    }

    private function attr(\DOMXPath $xpath, string $query, string $name): string
    {
        $nodes = $xpath->query($query);
        if ($nodes === false) {
            return '';
        }

        $node = $nodes->item(0);
        return $node instanceof \DOMElement ? $node->getAttribute($name) : '';
    }

    private function countNodes(\DOMXPath $xpath, string $query): int
    {
        $nodes = $xpath->query($query);

        return $nodes === false ? 0 : $nodes->length;
    }
}
