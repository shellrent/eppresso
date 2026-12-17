<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain\Dto;

use Eppresso\Model\Period;

/**
 * DTO for the domain:renew command (RFC 5731 §3.2.3).
 */
readonly class DomainRenewData
{
    public function __construct(
        public string $name,
        public \DateTimeImmutable $currentExpiryDate,
        public Period $period,
    ) {
    }
}
