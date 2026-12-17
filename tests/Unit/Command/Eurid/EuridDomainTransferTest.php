<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Eurid;

use Eppresso\Command\Domain\Dto\Eurid\EuridDomainTransferData;
use Eppresso\Command\Eurid\EuridDomainInfo;
use Eppresso\Command\Eurid\EuridDomainTransfer;
use Eppresso\Enum\Eurid\EuridTransferCodeAction;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Enum\TransferStatus;
use Eppresso\Model\Period;
use Eppresso\Response\Eurid\EuridDomainInfoResponse;
use Eppresso\Response\Eurid\EuridDomainTransferResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * EURid transfer (§6.7) and transfer code (§6.4.2, authInfo-1.1).
 */
final class EuridDomainTransferTest extends TestCase
{
    /**
     * @return iterable<string, array{\Closure(): mixed, string}>
     */
    public static function invalidRequests(): iterable
    {
        yield 'no transfer code' => [
            static fn () => EuridDomainTransferData::request('a.eu', ' ', 'c1', 'c2', ['c3']),
            'the transfer code (authInfo) is required',
        ];
        yield 'no registrant' => [
            static fn () => EuridDomainTransferData::request('a.eu', 'XXXX-1', '', 'c2', ['c3']),
            'the registrant is required',
        ];
        yield 'no billing contact' => [
            static fn () => EuridDomainTransferData::request('a.eu', 'XXXX-1', 'c1', '', ['c3']),
            'a billing contact is required',
        ];
        yield 'neither tech nor on-site' => [
            static fn () => EuridDomainTransferData::request('a.eu', 'XXXX-1', 'c1', 'c2'),
            'a tech contact or an on-site contact is required',
        ];
        yield 'ten tech contacts' => [
            static fn () => EuridDomainTransferData::request(
                'a.eu',
                'XXXX-1',
                'c1',
                'c2',
                array_map(static fn (int $i): string => 'c' . (10 + $i), range(1, 10)),
            ),
            'at most 9 tech contacts',
        ];
        yield 'six on-site contacts' => [
            static fn () => EuridDomainTransferData::request(
                'a.eu',
                'XXXX-1',
                'c1',
                'c2',
                onsiteContacts: ['a', 'b', 'c', 'd', 'e', 'f'],
            ),
            'at most 5 on-site contacts',
        ];
        yield 'period of 18 months' => [
            static fn () => EuridDomainTransferData::request(
                'a.eu',
                'XXXX-1',
                'c1',
                'c2',
                ['c3'],
                period: new Period(18, PeriodUnit::Month),
            ),
            'domain transfer: the period must be',
        ];
        yield 'invalid registrar reference' => [
            static fn () => EuridDomainTransferData::request(
                'a.eu',
                'XXXX-1',
                'c1',
                'c2',
                ['c3'],
                registrarReference: 'a b',
            ),
            'registrar reference',
        ];
    }

    /**
     * @param \Closure(): mixed $request
     */
    #[DataProvider('invalidRequests')]
    public function testInvalidRequestsAreRejected(\Closure $request, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $request();
    }

    public function testAnOnSiteContactIsEnoughWithoutATechContact(): void
    {
        $xml = (new EuridDomainTransfer(
            EuridDomainTransferData::request('a.eu', 'XXXX-1', 'c1', 'c2', onsiteContacts: ['c4']),
        ))->toXml();

        self::assertStringContainsString('<domain-ext:contact type="onsite">c4</domain-ext:contact>', $xml);
    }

    public function testAQueryHasNoPeriodNoAuthInfoAndNoExtension(): void
    {
        $xml = (new EuridDomainTransfer(EuridDomainTransferData::query('a.eu')))->toXml();

        self::assertStringContainsString('<transfer op="query">', $xml);
        self::assertStringNotContainsString('domain:period', $xml);
        self::assertStringNotContainsString('domain:authInfo', $xml);
        self::assertStringNotContainsString('<extension', $xml);
    }

    public function testAnApprovedRequestIsParsed(): void
    {
        $transfer = EuridDomainTransferResponse::fromXmlParser($this->fixture('domain-transfer-approved-response.xml'))
            ->transfer;

        self::assertNotNull($transfer);
        self::assertSame(TransferStatus::ServerApproved, $transfer->trStatus);
        self::assertSame('somedomain.eu', $transfer->name);
        self::assertSame('t000002', $transfer->acID);
        self::assertNull($transfer->details);
    }

    public function testAPendingRequestIsParsed(): void
    {
        $response = EuridDomainTransferResponse::fromXmlParser($this->fixture('domain-transfer-pending-response.xml'));

        self::assertTrue($response->isPending());
        self::assertSame(TransferStatus::Pending, $response->transfer?->trStatus);
        self::assertSame('eurid.eu', $response->transfer->acID);
    }

    public function testAQueryReturnsTheDetailsOfThePendingTransfer(): void
    {
        $transfer = EuridDomainTransferResponse::fromXmlParser($this->fixture('domain-transfer-query-response.xml'))
            ->transfer;

        self::assertNotNull($transfer);
        $details = $transfer->details;
        self::assertNotNull($details);
        self::assertSame(TransferStatus::Pending, $transfer->trStatus);
        self::assertSame('RANDOM CHECK', $details->reason);
        self::assertSame('c2424', $details->registrant);
        self::assertSame('c2423', $details->billingContact);
        self::assertSame(['c2425'], $details->techContacts);
        self::assertSame('BE', $details->registrantCountry);
        self::assertSame('registrar-reference', $details->registrarReference);
        self::assertEquals(new \DateTimeImmutable('2024-05-15T10:57:13.937Z'), $details->scheduledSuspensionDate);
        self::assertFalse($details->onHold);
    }

    public function testAResponseWithoutTrnDataHasNoTransfer(): void
    {
        $response = EuridDomainTransferResponse::fromXmlParser($this->fixture('domain-transfer-request-response.xml'));

        self::assertNull($response->transfer);
        self::assertSame(1000, $response->resultCode);
    }

    public function testTheTransferCodeAndItsValidityAreParsed(): void
    {
        $domain = EuridDomainInfoResponse::fromXmlParser($this->fixture('domain-info-transfer-code-response.xml'))
            ->domain;

        self::assertSame('XXXX-2EL6-HH6A-S65Z', $domain->transferCode?->code);
        self::assertEquals(new \DateTimeImmutable('2023-04-09T10:40:57.565Z'), $domain->transferCode->validUntil);
    }

    public function testADomainWithoutCodeHasNoTransferCode(): void
    {
        $domain = EuridDomainInfoResponse::fromXmlParser($this->fixture('domain-info-response.xml'))->domain;

        self::assertNull($domain->transferCode);
    }

    public function testACodeActionCannotGoWithAnAuthInfo(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('(2001)');

        new EuridDomainInfo('a.eu', 'XXXX-1', EuridTransferCodeAction::Request);
    }

    private function fixture(string $name): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/eurid/' . $name);
        self::assertIsString($xml);

        return new XmlParser($xml);
    }
}
