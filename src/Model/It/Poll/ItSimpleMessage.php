<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Enum\It\ItPollMessageType;

/**
 * A message about domains with no other data (extdom:simpleMsgData): "Domain has been deleted",
 * "Domain has been reassigned" or "Reserved domain has been registered".
 */
readonly class ItSimpleMessage implements ItPollMessage
{
    /**
     * @param list<string> $names
     */
    public function __construct(
        public array $names,
    ) {
    }

    public function type(): ItPollMessageType
    {
        return ItPollMessageType::Simple;
    }
}
