<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Enum\It\ItPollMessageType;
use Eppresso\Model\It\ItTransfer;

/**
 * A transfer message (domain:trnData): requested, rejected, cancelled, executed or expired.
 * $transfer->trade is set for a transfer with change of Registrant (extdom:trade).
 */
readonly class ItTransferMessage implements ItPollMessage
{
    public function __construct(
        public ItTransfer $transfer,
    ) {
    }

    public function type(): ItPollMessageType
    {
        return ItPollMessageType::Transfer;
    }
}
