<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Domain;

use Eppresso\Command\Domain\Dto\DomainTransferData;
use Eppresso\Command\Domain\DomainTransfer;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Enum\TransferOp;
use Eppresso\Model\Period;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class DomainTransferTest extends TestCase
{
    public function testXmlIsValidDomDocument(): void
    {
        $data = new DomainTransferData(
            name:     'example.com',
            op:       TransferOp::Request,
            period:   new Period(value: 1, unit: PeriodUnit::Year),
            authInfo: '2fooBAR',
        );
        $command = new DomainTransfer($data);
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()), 'toXml() must produce valid XML');
    }

    public function testRequestOpWithAuthInfo(): void
    {
        $data = new DomainTransferData(
            name:         'example.com',
            op:           TransferOp::Request,
            period:       new Period(value: 1, unit: PeriodUnit::Year),
            authInfo:     '2fooBAR',
            authInfoRoid: 'JD1234-REP',
        );
        $command = new DomainTransfer($data);
        $xml = $command->toXml();

        self::assertStringContainsString('op="request"', $xml);
        self::assertStringContainsString('domain:authInfo', $xml);
        self::assertStringContainsString('domain:pw', $xml);
        self::assertStringContainsString('2fooBAR', $xml);
        self::assertStringContainsString('roid="JD1234-REP"', $xml);
    }

    public function testQueryOpWithoutAuthInfo(): void
    {
        $data = new DomainTransferData(
            name: 'example.com',
            op:   TransferOp::Query,
        );
        $command = new DomainTransfer($data);
        $xml = $command->toXml();

        self::assertStringContainsString('op="query"', $xml);
        self::assertStringNotContainsString('domain:authInfo', $xml);
    }

    public function testApproveOp(): void
    {
        $data = new DomainTransferData(
            name: 'example.com',
            op:   TransferOp::Approve,
        );
        $command = new DomainTransfer($data);
        self::assertStringContainsString('op="approve"', $command->toXml());
    }

    public function testRejectOp(): void
    {
        $data = new DomainTransferData(
            name: 'example.com',
            op:   TransferOp::Reject,
        );
        $command = new DomainTransfer($data);
        self::assertStringContainsString('op="reject"', $command->toXml());
    }

    public function testCancelOp(): void
    {
        $data = new DomainTransferData(
            name: 'example.com',
            op:   TransferOp::Cancel,
        );
        $command = new DomainTransfer($data);
        self::assertStringContainsString('op="cancel"', $command->toXml());
    }

    public function testPeriodAbsentWhenNull(): void
    {
        $data = new DomainTransferData(
            name: 'example.com',
            op:   TransferOp::Query,
        );
        $command = new DomainTransfer($data);
        self::assertStringNotContainsString('domain:period', $command->toXml());
    }

    public function testPeriodPresentWhenSet(): void
    {
        $data = new DomainTransferData(
            name:   'example.com',
            op:     TransferOp::Request,
            period: new Period(value: 1, unit: PeriodUnit::Year),
        );
        $command = new DomainTransfer($data);
        $xml = $command->toXml();
        self::assertStringContainsString('domain:period', $xml);
        self::assertStringContainsString('unit="y"', $xml);
    }

    public function testXmlContainsClTRID(): void
    {
        $data = new DomainTransferData(name: 'example.com', op: TransferOp::Query);
        $command = new DomainTransfer($data);
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }

    public function testXmlStructureForRequest(): void
    {
        $data = new DomainTransferData(
            name:     'example.com',
            op:       TransferOp::Request,
            authInfo: '2fooBAR',
        );
        $command = new DomainTransfer($data);
        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('domain', RfcNamespaces::DOMAIN);

        $transferNodes = $xpath->query('//epp:command/epp:transfer[@op="request"]');
        $domainNodes   = $xpath->query('//epp:transfer/domain:transfer');

        self::assertNotFalse($transferNodes);
        self::assertNotFalse($domainNodes);
        self::assertSame(1, $transferNodes->length);
        self::assertSame(1, $domainNodes->length);
    }
}
