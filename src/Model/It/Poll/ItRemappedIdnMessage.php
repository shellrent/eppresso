<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Model\It\ItRemappedIdn;
use Eppresso\Enum\It\ItPollMessageType;

/**
 * "Requested IDN domain contains remapped chars" (extdom:remappedIdnData): the IDN name was
 * registered with replacement characters (Guidelines §2.2.2).
 */
readonly class ItRemappedIdnMessage implements ItPollMessage
{
    public function __construct(
        public ItRemappedIdn $remappedIdn,
    ) {
    }

    public function type(): ItPollMessageType
    {
        return ItPollMessageType::RemappedIdn;
    }
}
