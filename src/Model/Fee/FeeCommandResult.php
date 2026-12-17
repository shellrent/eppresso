<?php

declare(strict_types=1);

namespace Eppresso\Model\Fee;

use Eppresso\Enum\FeeCommandName;
use Eppresso\Model\Period;

/**
 * The price of one <fee:command> of a fee check response (RFC 8748 §5.1.1).
 */
readonly class FeeCommandResult
{
    /**
     * @param FeeCommandName $name       The priced command.
     * @param Period|null    $period     The period; null only for restore.
     * @param list<FeeItem>  $fees       The fees; none means no fee for the command.
     * @param list<FeeItem>  $credits    The credits (negative amounts).
     * @param bool           $standard   True when it is the standard fee of the class.
     * @param string|null    $reason     Why the command cannot be priced (with avail="0").
     * @param string|null    $customName The server-specific command of FeeCommandName::Custom.
     * @param string|null    $phase      Launch phase of the price (RFC 8334).
     * @param string|null    $subphase   Custom phase or subphase of the price.
     */
    public function __construct(
        public FeeCommandName $name,
        public ?Period $period = null,
        public array $fees = [],
        public array $credits = [],
        public bool $standard = false,
        public ?string $reason = null,
        public ?string $customName = null,
        public ?string $phase = null,
        public ?string $subphase = null,
    ) {
    }

    /**
     * The net amount: the sum of fees and credits, with the largest scale among them; "0" when
     * there are none.
     */
    public function total(): string
    {
        return FeeAmount::sum(array_map(
            static fn (FeeItem $item): string => $item->amount,
            [...$this->fees, ...$this->credits],
        ));
    }
}
