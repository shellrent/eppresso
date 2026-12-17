<?php

declare(strict_types=1);

namespace Eppresso\Model\It;

use Eppresso\Enum\DomainStatus;
use Eppresso\Enum\It\ItOwnStatus;
use Eppresso\Enum\RgpStatus;

/**
 * The status of a Registro.it domain.
 *
 * Registro.it describes a domain with a combination of statuses (Technical Guidelines v4.0,
 * §2.3.1) sent in three places of a domain:info response: the RFC domain:status, the grace
 * period rgp:rgpStatus and the Registry extdom:ownStatus. For example "inactive/dnsHold" is
 * domain:status "inactive" plus ownStatus "dnsHold", and "pendingDelete/redemptionPeriod" is
 * domain:status "pendingDelete" plus rgpStatus "redemptionPeriod".
 */
readonly class ItDomainStatus
{
    /**
     * @param list<DomainStatus> $statuses    The domain:status values.
     * @param list<RgpStatus>    $rgpStatuses The rgp:rgpStatus values.
     * @param list<ItOwnStatus>  $ownStatuses The extdom:ownStatus values.
     * @param list<string>       $unknown     Values sent by the registry that none of the enums knows.
     */
    public function __construct(
        public array $statuses = [],
        public array $rgpStatuses = [],
        public array $ownStatuses = [],
        public array $unknown = [],
    ) {
    }

    /**
     * Builds the status from the "s" values as sent; values that no enum knows go to $unknown.
     *
     * @param list<string> $statuses    domain:status values.
     * @param list<string> $rgpStatuses rgp:rgpStatus values.
     * @param list<string> $ownStatuses extdom:ownStatus values.
     */
    public static function fromValues(array $statuses, array $rgpStatuses = [], array $ownStatuses = []): self
    {
        $unknown = [];

        return new self(
            statuses:    self::cases(DomainStatus::class, $statuses, $unknown),
            rgpStatuses: self::cases(RgpStatus::class, $rgpStatuses, $unknown),
            ownStatuses: self::cases(ItOwnStatus::class, $ownStatuses, $unknown),
            unknown:     $unknown,
        );
    }

    public function has(DomainStatus|RgpStatus|ItOwnStatus $status): bool
    {
        $values = match (true) {
            $status instanceof DomainStatus => $this->statuses,
            $status instanceof RgpStatus    => $this->rgpStatuses,
            $status instanceof ItOwnStatus  => $this->ownStatuses,
        };

        return in_array($status, $values, true);
    }

    /**
     * The status in the notation of the Guidelines, e.g. "inactive/dnsHold" or
     * "pendingDelete/redemptionPeriod": domain:status values, then rgpStatus, then ownStatus,
     * then the unknown values, separated by "/".
     */
    public function compound(): string
    {
        return implode('/', [
            ...array_map(static fn (DomainStatus $s): string => $s->value, $this->statuses),
            ...array_map(static fn (RgpStatus $s): string => $s->value, $this->rgpStatuses),
            ...array_map(static fn (ItOwnStatus $s): string => $s->value, $this->ownStatuses),
            ...$this->unknown,
        ]);
    }

    public function __toString(): string
    {
        return $this->compound();
    }

    /**
     * @template T of \BackedEnum
     * @param class-string<T> $enum
     * @param list<string>    $values
     * @param list<string>    $unknown
     * @return list<T>
     */
    private static function cases(string $enum, array $values, array &$unknown): array
    {
        $cases = [];
        foreach ($values as $value) {
            $case = $enum::tryFrom($value);
            if ($case !== null) {
                $cases[] = $case;
            } else {
                $unknown[] = $value;
            }
        }

        return $cases;
    }
}
