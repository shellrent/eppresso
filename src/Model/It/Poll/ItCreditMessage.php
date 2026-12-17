<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Enum\It\ItPollMessageType;

/**
 * A credit message (extepp:creditMsgData): "Credit is under the threshold set by the registrar",
 * "The Registrar is in low credit", "Out of funds: only not invoiced operations are allowed" or
 * "Normal balance: all operations are allowed". The amounts are kept as sent (decimal strings).
 */
readonly class ItCreditMessage implements ItPollMessage
{
    public function __construct(
        public string $credit,
        public ?\DateTimeImmutable $untilDate = null,
        public ?string $creditNeeded = null,
    ) {
    }

    public function type(): ItPollMessageType
    {
        return ItPollMessageType::Credit;
    }
}
