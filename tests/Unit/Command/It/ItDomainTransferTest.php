<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\It;

use Eppresso\Command\Domain\Dto\It\ItDomainTransferData;
use Eppresso\Command\It\ItDomainTransfer;
use Eppresso\Enum\TransferOp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Registro.it domain transfer and transfer-trade, Technical Guidelines v4.0 §3.4 and §3.5.
 */
final class ItDomainTransferTest extends TestCase
{
    /**
     * @return iterable<string, array{ItDomainTransferData, TransferOp}>
     */
    public static function operations(): iterable
    {
        yield 'request' => [ItDomainTransferData::request('esempio.it', '22fooBAR'), TransferOp::Request];
        yield 'trade' => [
            ItDomainTransferData::trade('esempio.it', '22fooBAR', 'ml001', 'NEW2fooBAR'),
            TransferOp::Request,
        ];
        yield 'query' => [ItDomainTransferData::query('esempio.it'), TransferOp::Query];
        yield 'cancel' => [ItDomainTransferData::cancel('esempio.it'), TransferOp::Cancel];
        yield 'approve' => [ItDomainTransferData::approve('esempio.it'), TransferOp::Approve];
        yield 'reject' => [ItDomainTransferData::reject('esempio.it'), TransferOp::Reject];
    }

    #[DataProvider('operations')]
    public function testEachOperationSendsItsOp(ItDomainTransferData $data, TransferOp $op): void
    {
        $xml = (new ItDomainTransfer($data))->toXml();

        self::assertSame($op, $data->op);
        self::assertStringContainsString('<transfer op="' . $op->value . '">', $xml);
        self::assertStringNotContainsString('domain:period', $xml);
        self::assertSame($data->trade !== null, str_contains($xml, '<extdom:trade'));
        self::assertSame($op === TransferOp::Query, (new ItDomainTransfer($data))->isRetrySafe());
    }

    public function testWithoutAuthInfoThereIsNoAuthInfoElement(): void
    {
        self::assertStringNotContainsString(
            'domain:authInfo',
            (new ItDomainTransfer(ItDomainTransferData::approve('esempio.it')))->toXml(),
        );
    }

    public function testTheDataCannotBeBuiltWithoutANamedConstructor(): void
    {
        self::assertTrue((new \ReflectionMethod(ItDomainTransferData::class, '__construct'))->isPrivate());
    }

    /**
     * @return iterable<string, array{\Closure(): ItDomainTransferData, string}>
     */
    public static function invalidTransfers(): iterable
    {
        yield 'request without authInfo' => [
            static fn () => ItDomainTransferData::request('esempio.it', ''),
            'authInfo of the domain is required',
        ];
        yield 'trade without authInfo' => [
            static fn () => ItDomainTransferData::trade('esempio.it', '', 'ml001', 'NEW2fooBAR'),
            'authInfo of the domain is required',
        ];
        yield 'trade without Registrant' => [
            static fn () => ItDomainTransferData::trade('esempio.it', '22fooBAR', '', 'NEW2fooBAR'),
            'new Registrant ID is empty',
        ];
        yield 'trade with a short new authInfo' => [
            static fn () => ItDomainTransferData::trade('esempio.it', '22fooBAR', 'ml001', 'short'),
            'authInfo of 8 to 32 characters',
        ];
        yield 'trade with the same authInfo' => [
            static fn () => ItDomainTransferData::trade('esempio.it', '22fooBAR', 'ml001', '22fooBAR'),
            'must differ',
        ];
    }

    /**
     * @param \Closure(): ItDomainTransferData $build
     */
    #[DataProvider('invalidTransfers')]
    public function testRulesOfSectionsThreeFourAndThreeFive(\Closure $build, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $build();
    }
}
