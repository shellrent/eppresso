<?php

declare(strict_types=1);

namespace Eppresso\Model\Eurid;

/**
 * Whether a domain is eligible for the DNSSEC discount (dnssecEligibility-1.0, Registration
 * Guidelines Part 2, June 2026, chapter 12).
 */
readonly class EuridDnssecEligibility
{
    /**
     * @param string            $message The reason given by the registry.
     * @param int               $code    The registry code of the reason (e.g. 1001 eligible, 2000 not eligible).
     * @param EuridIdnName|null $idn     The ACE and Unicode forms of an IDN.
     */
    public function __construct(
        public string $name,
        public bool $eligible,
        public string $message,
        public int $code,
        public ?EuridIdnName $idn = null,
    ) {
    }
}
