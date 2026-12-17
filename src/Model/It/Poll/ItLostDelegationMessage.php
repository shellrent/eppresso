<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Enum\It\ItPollMessageType;

/**
 * "Lost delegation" (extdom:dlgMsgData): the domains in $names used the name server $nameserver,
 * subordinate to a domain that has been deleted.
 */
readonly class ItLostDelegationMessage implements ItPollMessage
{
    /**
     * @param list<string> $names
     */
    public function __construct(
        public array $names,
        public string $nameserver,
    ) {
    }

    public function type(): ItPollMessageType
    {
        return ItPollMessageType::LostDelegation;
    }
}
