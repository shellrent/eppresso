<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\It;

use Eppresso\Enum\TransferStatus;
use Eppresso\Response\It\ItDomainTransferResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ItDomainTransferResponseTest extends TestCase
{
    private static function parse(string $xml): ItDomainTransferResponse
    {
        return ItDomainTransferResponse::fromXmlParser(new XmlParser($xml));
    }

    private static function fixture(string $name): string
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/' . $name);
        self::assertIsString($xml);

        return $xml;
    }

    /**
     * @return iterable<string, array{string, int, TransferStatus}>
     */
    public static function responses(): iterable
    {
        yield 'request (§3.4.3)' => ['it/domain-transfer-request-response.xml', 1001, TransferStatus::Pending];
        yield 'cancel (§3.4.5)' => ['it/domain-transfer-cancel-response.xml', 1001, TransferStatus::ClientCancelled];
        yield 'approve (§3.4.7)' => ['it/domain-transfer-approve-response.xml', 1001, TransferStatus::ClientApproved];
        yield 'reject (§3.4.9)' => ['it/domain-transfer-reject-response.xml', 1001, TransferStatus::ClientRejected];
        yield 'query (§4.2.3.2)' => ['it/domain-transfer-query-pending-response.xml', 1000, TransferStatus::Pending];
    }

    #[DataProvider('responses')]
    public function testOfficialResponses(string $fixture, int $code, TransferStatus $status): void
    {
        $response = self::parse(self::fixture($fixture));

        self::assertSame($code, $response->resultCode);
        self::assertNotNull($response->transfer);
        self::assertSame('esempio.it', $response->transfer->name);
        self::assertSame($status, $response->transfer->trStatus);
        self::assertSame('NEW-REGISTRAR', $response->transfer->reID);
        self::assertSame('DEMO-REGISTRAR', $response->transfer->acID);
        self::assertNull($response->transfer->trade);
    }

    public function testTradeIsShownToTheRegistrarThatRequestedIt(): void
    {
        $cases = [
            'it/domain-transfer-trade-response.xml'       => 'ml001',
            'it/domain-transfer-query-trade-response.xml' => 'MM2-001',
        ];
        foreach ($cases as $fixture => $registrant) {
            $trade = self::parse(self::fixture($fixture))->transfer?->trade;

            self::assertNotNull($trade, $fixture);
            self::assertSame($registrant, $trade->newRegistrant);
            self::assertSame('NEW2fooBAR', $trade->newAuthInfo);
        }
    }

    public function testResponseWithoutResDataHasNoTransfer(): void
    {
        $response = self::parse(self::fixture('rfc/domain-update-response.xml'));

        self::assertSame(1000, $response->resultCode);
        self::assertNull($response->transfer);
    }
}
