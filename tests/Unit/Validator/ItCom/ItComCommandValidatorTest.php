<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Validator\ItCom;

use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\DomainRenewData;
use Eppresso\Command\Domain\Dto\DomainUpdateData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCheckData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCreateData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainRenewData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainRestoreData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainUpdateData;
use Eppresso\Enum\FeeCommandName;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Model\Fee\FeeCharge;
use Eppresso\Model\Fee\FeeCheckCommand;
use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;
use Eppresso\Validator\ItCom\ItComCommandValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The rules of the .it.com EPP Manual v1.9.
 */
final class ItComCommandValidatorTest extends TestCase
{
    /**
     * @return iterable<string, array{Period}>
     */
    public static function validPeriods(): iterable
    {
        yield '1 year' => [new Period(1)];
        yield '10 years' => [new Period(10)];
        yield '1 month, rounded up to 1 year' => [new Period(1, PeriodUnit::Month)];
        yield '18 months, 2 years' => [new Period(18, PeriodUnit::Month)];
        yield '120 months' => [new Period(120, PeriodUnit::Month)];
    }

    #[DataProvider('validPeriods')]
    public function testValidPeriods(Period $period): void
    {
        ItComCommandValidator::assertPeriod($period);
        $this->addToAssertionCount(1);
    }

    /**
     * @return iterable<string, array{Period}>
     */
    public static function invalidPeriods(): iterable
    {
        yield '0 years' => [new Period(0)];
        yield '11 years' => [new Period(11)];
        yield '0 months' => [new Period(0, PeriodUnit::Month)];
        yield '121 months, 11 years' => [new Period(121, PeriodUnit::Month)];
    }

    #[DataProvider('invalidPeriods')]
    public function testInvalidPeriods(Period $period): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('from 1 to 10 years');

        ItComCommandValidator::assertPeriod($period);
    }

    public function testRenewInMonths(): void
    {
        $data = new ItComDomainRenewData(
            new DomainRenewData('a.it.com', new \DateTimeImmutable('2027-01-01'), new Period(24, PeriodUnit::Month)),
        );

        self::assertSame(PeriodUnit::Month, $data->base->period->unit);
    }

    public function testCreateWithSixHostAttributes(): void
    {
        $nameservers = array_map(static fn (int $i): Nameserver => new Nameserver("ns$i.a.it.com", []), range(1, 6));

        $data = new ItComDomainCreateData($this->create($nameservers));

        self::assertCount(6, $data->base->nameservers);
    }

    public function testCreateWithSevenNameserversIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('at most 6 name servers, 7 given');

        new ItComDomainCreateData(
            $this->create(array_map(static fn (int $i): string => "ns$i.example.net", range(1, 7))),
        );
    }

    public function testCreateMixingHostObjectsAndAttributesIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('host objects (strings) and host attributes (Nameserver) together');

        new ItComDomainCreateData($this->create(['ns1.example.net', new Nameserver('ns2.a.it.com', [])]));
    }

    public function testUpdateMixingHostObjectsAndAttributesIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ItComDomainUpdateData(new DomainUpdateData(
            'a.it.com',
            addNameservers: ['ns1.example.net', new Nameserver('ns2.a.it.com', [])],
        ));
    }

    public function testUpdateMayRemoveHostObjectsAndAddHostAttributes(): void
    {
        $data = new ItComDomainUpdateData(new DomainUpdateData(
            'a.it.com',
            addNameservers: [new Nameserver('ns1.a.it.com', [])],
            remNameservers: ['ns1.example.net'],
        ));

        self::assertCount(1, $data->base->remNameservers);
    }

    /**
     * @return iterable<string, array{FeeCheckCommand, string}>
     */
    public static function refusedFeeChecks(): iterable
    {
        yield 'delete' => [new FeeCheckCommand(FeeCommandName::Delete), 'not delete'];
        yield 'update' => [new FeeCheckCommand(FeeCommandName::Update), 'not update'];
        yield 'custom' => [new FeeCheckCommand(FeeCommandName::Custom, customName: 'x'), 'not custom'];
        yield 'restore with a period' => [new FeeCheckCommand(FeeCommandName::Restore, new Period(1)), 'no period'];
        yield 'renew of 11 years' => [new FeeCheckCommand(FeeCommandName::Renew, new Period(11)), '1 to 10 years'];
    }

    #[DataProvider('refusedFeeChecks')]
    public function testRefusedFeeChecks(FeeCheckCommand $command, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        new ItComDomainCheckData(['a.it.com'], [$command]);
    }

    public function testFeeCurrencyIsOnlyUsd(): void
    {
        new ItComDomainCheckData(['a.it.com'], [new FeeCheckCommand(FeeCommandName::Create)], 'USD');
        new ItComDomainRestoreData('a.it.com', new FeeCharge('40.00'));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('only in USD, EUR given');
        new ItComDomainRestoreData('a.it.com', new FeeCharge('40.00', 'EUR'));
    }

    public function testCheckCurrencyIsOnlyUsd(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ItComDomainCheckData(['a.it.com'], [new FeeCheckCommand(FeeCommandName::Create)], 'EUR');
    }

    /**
     * @param array<string|Nameserver> $nameservers
     */
    private function create(array $nameservers): DomainCreateData
    {
        return new DomainCreateData('a.it.com', new Period(1), $nameservers, 'c123', authInfo: '2fooBAR');
    }
}
