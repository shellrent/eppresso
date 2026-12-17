<?php

declare(strict_types=1);

namespace Eppresso\Model\Eurid;

/**
 * The DNSQuality score of a domain (dnsQuality-2.0, Registration Guidelines Part 2, June 2026,
 * chapter 11).
 */
readonly class EuridDnsQuality
{
    public function __construct(
        public string $name,
        public string $score,
        public ?\DateTimeImmutable $checkTime = null,
    ) {
    }
}
