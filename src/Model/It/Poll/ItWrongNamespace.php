<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

/**
 * An obsolete namespace declared at login and the namespace to use instead.
 */
readonly class ItWrongNamespace
{
    public function __construct(
        public ?string $wrongNamespace,
        public string $rightNamespace,
    ) {
    }
}
