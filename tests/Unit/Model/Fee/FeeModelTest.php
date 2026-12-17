<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Model\Fee;

use Eppresso\Enum\FeeCommandName;
use Eppresso\Model\Fee\FeeAmount;
use Eppresso\Model\Fee\FeeCharge;
use Eppresso\Model\Fee\FeeCheckCommand;
use Eppresso\Model\Period;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The generic fee model (RFC 8748): no registry rules, exact decimal sums.
 */
final class FeeModelTest extends TestCase
{
    /**
     * @return iterable<string, array{list<string>, string}>
     */
    public static function sums(): iterable
    {
        yield 'none' => [[], '0'];
        yield 'fee and credit' => [['10.00', '-5.00'], '5.00'];
        yield 'largest scale' => [['5', '2.5', '0.125'], '7.625'];
        yield 'exact, no float error' => [['0.10', '0.20'], '0.30'];
        yield 'negative total' => [['-0.5', '0.25'], '-0.25'];
        yield 'zero has no sign' => [['1', '-1.00'], '0.00'];
        yield 'beyond 64 bits' => [['99999999999999999999.99', '0.01'], '100000000000000000000.00'];
        yield 'signs and leading dot' => [['+1', '.5'], '1.5'];
    }

    /**
     * @param list<string> $amounts
     */
    #[DataProvider('sums')]
    public function testSum(array $amounts, string $expected): void
    {
        self::assertSame($expected, FeeAmount::sum($amounts));
    }

    public function testSumRejectsWhatIsNotADecimal(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        FeeAmount::sum(['1e3']);
    }

    public function testAnyCurrencyAndNoCurrency(): void
    {
        self::assertSame('EUR', (new FeeCharge('5.00', 'EUR'))->currency);
        self::assertNull((new FeeCharge('5.00'))->currency);
    }

    /**
     * @return iterable<string, array{string, ?string, string}>
     */
    public static function invalidCharges(): iterable
    {
        yield 'negative fee' => ['-1.00', null, 'zero or more'];
        yield 'not a number' => ['ten', null, 'zero or more'];
        yield 'lower-case currency' => ['1.00', 'usd', 'three upper-case letters'];
        yield 'currency too long' => ['1.00', 'EURO', 'three upper-case letters'];
    }

    #[DataProvider('invalidCharges')]
    public function testInvalidCharges(string $amount, ?string $currency, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        new FeeCharge($amount, $currency);
    }

    public function testCheckCommandOptions(): void
    {
        $command = new FeeCheckCommand(FeeCommandName::Custom, new Period(1), 'sync', 'sunrise', 'tm');

        self::assertSame('sync', $command->customName);
        self::assertNull((new FeeCheckCommand(FeeCommandName::Renew))->period);
    }

    /**
     * @return iterable<string, array{\Closure(): FeeCheckCommand, string}>
     */
    public static function invalidCheckCommands(): iterable
    {
        yield 'custom without customName' => [
            static fn () => new FeeCheckCommand(FeeCommandName::Custom),
            'needs a customName',
        ];
        yield 'customName on create' => [
            static fn () => new FeeCheckCommand(FeeCommandName::Create, customName: 'sync'),
            'only it can have one',
        ];
        yield 'subphase without phase' => [
            static fn () => new FeeCheckCommand(FeeCommandName::Create, subphase: 'landrush'),
            'subphase needs a phase',
        ];
        yield 'blank phase' => [
            static fn () => new FeeCheckCommand(FeeCommandName::Create, phase: ' '),
            'phase must not be blank',
        ];
    }

    /**
     * @param \Closure(): FeeCheckCommand $build
     */
    #[DataProvider('invalidCheckCommands')]
    public function testInvalidCheckCommands(\Closure $build, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $build();
    }
}
