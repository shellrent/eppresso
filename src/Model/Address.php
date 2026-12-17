<?php

declare(strict_types=1);

namespace Eppresso\Model;

/**
 * Postal address as defined in RFC 5733.
 */
readonly class Address
{
    /**
     * @param array<string> $street One to three street lines.
     */
    public function __construct(
        public array $street,
        public string $city,
        public ?string $sp,
        public ?string $pc,
        public string $cc,
    ) {
    }
}
