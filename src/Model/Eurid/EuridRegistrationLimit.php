<?php

declare(strict_types=1);

namespace Eppresso\Model\Eurid;

/**
 * The monthly registration limit of the Registrar (registrationLimit-1.1, Registration
 * Guidelines Part 2, June 2026, §10.4).
 */
readonly class EuridRegistrationLimit
{
    /**
     * @param int|null                $maxMonthlyRegistrations Null when the Registrar has no limit.
     * @param \DateTimeImmutable|null $limitedUntil            Set when the limit is reached.
     */
    public function __construct(
        public int $monthlyRegistrations,
        public ?int $maxMonthlyRegistrations = null,
        public ?\DateTimeImmutable $limitedUntil = null,
    ) {
    }

    public function isLimited(): bool
    {
        return $this->limitedUntil !== null;
    }
}
