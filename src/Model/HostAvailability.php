<?php

declare(strict_types=1);

namespace Eppresso\Model;

/**
 * Availability result for a single host name from a host:check response (RFC 5732).
 */
readonly class HostAvailability
{
    public function __construct(
        public string $name,
        public bool $available,
        public ?string $reason = null,
    ) {
    }
}
