<?php

declare(strict_types=1);

namespace Eppresso\Validator\ItCom;

use Eppresso\Enum\FeeCommandName;
use Eppresso\Enum\Launch\LaunchObjectType;
use Eppresso\Enum\Launch\LaunchPhaseName;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Model\Fee\FeeCharge;
use Eppresso\Model\Fee\FeeCheckCommand;
use Eppresso\Model\Launch\LaunchCreate;
use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;

/**
 * Rules of the .it.com EPP Manual v1.9 checked before sending; the messages carry the result
 * code the registry would return.
 */
final class ItComCommandValidator
{
    /** The only currency of .it.com (§5, §15, §18, §19, §21). */
    public const string CURRENCY = 'USD';

    /** Most name servers of a domain (§15, §17). */
    public const int MAX_NAMESERVERS = 6;

    /** Fee commands that .it.com prices (§5). */
    private const array FEE_COMMANDS = [
        FeeCommandName::Create,
        FeeCommandName::Renew,
        FeeCommandName::Transfer,
        FeeCommandName::Restore,
    ];

    /**
     * Periods of create, renew, transfer and fee check (§5, §15, §19, §21): in years, or in
     * months rounded up to whole years, from 1 to 10 years (1 to 120 months).
     *
     * @throws \InvalidArgumentException
     */
    public static function assertPeriod(Period $period): void
    {
        $years = $period->unit === PeriodUnit::Month ? (int) ceil($period->value / 12) : $period->value;
        if ($period->value < 1 || $years > 10) {
            throw new \InvalidArgumentException(sprintf(
                '.it.com periods must be from 1 to 10 years (1 to 120 months), %d%s given (2004).',
                $period->value,
                $period->unit->value,
            ));
        }
    }

    /**
     * Name servers of a create (§15): optional, at most 6, either all host objects (strings) or
     * all host attributes (Nameserver), never mixed.
     *
     * @param array<string|Nameserver> $nameservers
     * @throws \InvalidArgumentException
     */
    public static function assertCreateNameservers(array $nameservers): void
    {
        if (count($nameservers) > self::MAX_NAMESERVERS) {
            throw new \InvalidArgumentException(sprintf(
                '.it.com domains have at most %d name servers, %d given (2004).',
                self::MAX_NAMESERVERS,
                count($nameservers),
            ));
        }

        self::assertSameNameserverForm($nameservers);
    }

    /**
     * Name servers added or removed by an update (§17): host objects and host attributes are
     * never mixed in the same list.
     *
     * @param array<string|Nameserver> $nameservers
     * @throws \InvalidArgumentException
     */
    public static function assertSameNameserverForm(array $nameservers): void
    {
        $objects    = count(array_filter($nameservers, 'is_string'));
        $attributes = count($nameservers) - $objects;
        if ($objects > 0 && $attributes > 0) {
            throw new \InvalidArgumentException(
                '.it.com does not accept host objects (strings) and host attributes (Nameserver) together (2004).',
            );
        }
    }

    /**
     * A fee check command (§5): create, renew, transfer or restore, with a valid period; restore
     * has no period.
     *
     * @throws \InvalidArgumentException
     */
    public static function assertFeeCheckCommand(FeeCheckCommand $command): void
    {
        if (!in_array($command->name, self::FEE_COMMANDS, true)) {
            throw new \InvalidArgumentException(sprintf(
                '.it.com prices only create, renew, transfer and restore, not %s (§5).',
                $command->name->value,
            ));
        }

        if ($command->period === null) {
            return;
        }

        if ($command->name === FeeCommandName::Restore) {
            throw new \InvalidArgumentException('A .it.com restore fee has no period (§5).');
        }

        self::assertPeriod($command->period);
    }

    /**
     * The currency of fee commands: absent or USD.
     *
     * @throws \InvalidArgumentException
     */
    public static function assertCurrency(?string $currency): void
    {
        if ($currency !== null && $currency !== self::CURRENCY) {
            throw new \InvalidArgumentException(sprintf(
                '.it.com fees are only in %s, %s given (2004).',
                self::CURRENCY,
                $currency,
            ));
        }
    }

    /**
     * A launch create (§25): a sunrise create makes an application with at least one SMD and name
     * servers only as host objects; a claims create has at least one accepted notice.
     *
     * @param array<string|Nameserver> $nameservers
     * @throws \InvalidArgumentException
     */
    public static function assertLaunchCreate(LaunchCreate $launch, array $nameservers): void
    {
        switch ($launch->phase->phase) {
            case LaunchPhaseName::Sunrise:
                if ($launch->type === LaunchObjectType::Registration) {
                    throw new \InvalidArgumentException(
                        'A .it.com sunrise create makes an application, not a registration (2306, §25).',
                    );
                }
                if ($launch->encodedSignedMarks === []) {
                    throw new \InvalidArgumentException(
                        'A .it.com sunrise create needs a signed mark (SMD) (2306, §25).',
                    );
                }
                foreach ($nameservers as $nameserver) {
                    if ($nameserver instanceof Nameserver) {
                        throw new \InvalidArgumentException(
                            'A .it.com sunrise create accepts name servers only as host objects (strings) (2306, §25).',
                        );
                    }
                }
                break;
            case LaunchPhaseName::Claims:
                if ($launch->notices === []) {
                    throw new \InvalidArgumentException(
                        'A .it.com claims create needs an accepted claims notice (2306, §25).',
                    );
                }
                break;
            default:
                break;
        }
    }

    /**
     * @throws \InvalidArgumentException
     */
    public static function assertFeeCharge(?FeeCharge $fee): void
    {
        self::assertCurrency($fee?->currency);
    }
}
