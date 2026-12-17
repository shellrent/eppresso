<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Enum\It\ItPollMessageType;

/**
 * "Refund renews for bulk transferring domains in autoRenewPeriod"
 * (extdom:refundRenewsForBulkTransferMsgData): one message for all the domains of a bulk transfer.
 */
readonly class ItBulkTransferRefundMessage implements ItPollMessage
{
    public function __construct(
        public int $domainsNum,
        public string $amount,
        public string $bulkTransferId,
    ) {
    }

    public function type(): ItPollMessageType
    {
        return ItPollMessageType::BulkTransferRefund;
    }
}
