<?php

declare(strict_types=1);

namespace Eppresso\Model;

/**
 * Availability result for a single domain name from a domain:check response (RFC 5731).
 */
readonly class DomainAvailability
{
    public function __construct(
        public string $name,
        public bool $available,
        public ?string $reason = null,
    ) {
    }
}
