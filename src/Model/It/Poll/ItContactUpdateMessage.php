<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Model\It\ItContact;
use Eppresso\Enum\It\ItPollMessageType;

/**
 * A Registrant updated by the Registry (contact:infData with extcon:infData): "Contact has been
 * updated due to accuracy procedure", "Contact has been updated by Registry" or "… at the request
 * of Registrant". $contact holds the new data.
 */
readonly class ItContactUpdateMessage implements ItPollMessage
{
    public function __construct(
        public ItContact $contact,
    ) {
    }

    public function type(): ItPollMessageType
    {
        return ItPollMessageType::ContactUpdate;
    }
}
