<?php

declare(strict_types=1);

namespace Eppresso\Model\Eurid;

/**
 * The hit points of the Registrar (registrarHitPoints-1.0, Registration Guidelines Part 2,
 * June 2026, §10.3): points collected for excessive use of the system, and the block that
 * follows when they reach the maximum.
 */
readonly class EuridHitPoints
{
    public function __construct(
        public int $hitPoints,
        public int $maxHitPoints,
        public ?\DateTimeImmutable $blockedUntil = null,
    ) {
    }

    public function isBlocked(): bool
    {
        return $this->blockedUntil !== null;
    }
}
