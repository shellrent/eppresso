<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Model\It\ItDomainStatus;
use Eppresso\Enum\It\ItPollMessageType;

/**
 * A domain changed status (extdom:chgStatusMsgData): "DNS check ended successfully",
 * "redemptionPeriod is started", "Hold by server is started" and the other events of
 * Guidelines §6.7.4. $targetStatus is the status the domain moved to.
 */
readonly class ItStatusChangeMessage implements ItPollMessage
{
    public function __construct(
        public string $name,
        public ItDomainStatus $targetStatus,
    ) {
    }

    public function type(): ItPollMessageType
    {
        return ItPollMessageType::StatusChange;
    }
}
