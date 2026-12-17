<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Enum\It\ItPollMessageType;

/**
 * "Wrong namespace in Login Request" (extepp:wrongNamespaceReminder): the login declared
 * obsolete namespaces.
 */
readonly class ItWrongNamespaceMessage implements ItPollMessage
{
    /**
     * @param list<ItWrongNamespace> $namespaces
     */
    public function __construct(
        public array $namespaces,
    ) {
    }

    public function type(): ItPollMessageType
    {
        return ItPollMessageType::WrongNamespace;
    }
}
