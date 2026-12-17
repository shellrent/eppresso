<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Enum\It\ItPollMessageType;

/**
 * A payload the client does not know, or could not parse. $xml holds the elements of <resData>
 * and <extension>; $parseError is set when the payload was recognized but invalid. The message
 * can be acknowledged as any other.
 */
readonly class ItUnknownMessage implements ItPollMessage
{
    public function __construct(
        public string $xml,
        public ?string $parseError = null,
    ) {
    }

    public function type(): ItPollMessageType
    {
        return ItPollMessageType::Unknown;
    }
}
