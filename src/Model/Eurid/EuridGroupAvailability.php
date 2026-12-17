<?php

declare(strict_types=1);

namespace Eppresso\Model\Eurid;

/**
 * The result of a name server group or key group check for one name (§7.2.3, §8.3.3): the
 * reason says why a name is not available ("in use", invalid name...).
 */
readonly class EuridGroupAvailability
{
    public function __construct(
        public string $name,
        public bool $available,
        public ?string $reason = null,
    ) {
    }
}
