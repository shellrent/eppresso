<?php

declare(strict_types=1);

namespace Eppresso\Model;

/**
 * Availability result for a single contact ID from a contact:check response (RFC 5733).
 */
readonly class ContactAvailability
{
    public function __construct(
        public string $id,
        public bool $available,
        public ?string $reason = null,
    ) {
    }
}
