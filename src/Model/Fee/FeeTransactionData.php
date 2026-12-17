<?php

declare(strict_types=1);

namespace Eppresso\Model\Fee;

use Eppresso\Model\Period;

/**
 * The fee data of a create, renew, transfer, update or delete response, or of a transfer
 * query (RFC 8748 §5.1.2, §5.2): <fee:creData>, <fee:renData>, <fee:trnData>, <fee:updData>,
 * <fee:delData>.
 */
readonly class FeeTransactionData
{
    /**
     * @param string|null   $currency    The currency (mandatory for RFC 8748, tolerated if missing).
     * @param Period|null   $period      The period, in a transfer query.
     * @param list<FeeItem> $fees        The fees charged.
     * @param list<FeeItem> $credits     The credits refunded (negative amounts).
     * @param string|null   $balance     The account balance after the command, a decimal string.
     * @param string|null   $creditLimit The credit limit of the account, a decimal string.
     */
    public function __construct(
        public ?string $currency,
        public ?Period $period = null,
        public array $fees = [],
        public array $credits = [],
        public ?string $balance = null,
        public ?string $creditLimit = null,
    ) {
    }

    /**
     * The net amount: the sum of fees and credits; "0" when there are none.
     */
    public function total(): string
    {
        return FeeAmount::sum(array_map(
            static fn (FeeItem $item): string => $item->amount,
            [...$this->fees, ...$this->credits],
        ));
    }
}
