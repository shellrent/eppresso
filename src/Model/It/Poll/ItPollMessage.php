<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Enum\It\ItPollMessageType;

/**
 * The typed payload of a Registro.it poll message (Technical Guidelines v4.0, §6.7).
 */
interface ItPollMessage
{
    public function type(): ItPollMessageType;
}
