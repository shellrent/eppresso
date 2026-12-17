<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Enum\It\ItPollMessageType;

/**
 * A refund or a delayed debit for a domain (extdom:delayedDebitAndRefundMsgData), e.g.
 * "Refund renew for deleting domain in autoRenewPeriod". The amount is kept as sent.
 */
readonly class ItDebitOrRefundMessage implements ItPollMessage
{
    public function __construct(
        public string $name,
        public string $amount,
        public ?\DateTimeImmutable $debitDate = null,
    ) {
    }

    public function type(): ItPollMessageType
    {
        return ItPollMessageType::DebitOrRefund;
    }
}
