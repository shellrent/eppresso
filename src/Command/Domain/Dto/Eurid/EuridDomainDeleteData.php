<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain\Dto\Eurid;

use Eppresso\Enum\Eurid\EuridDomainDeleteMode;

/**
 * DTO for the EURid domain:delete command (Registration Guidelines Part 2, June 2026, §6.8).
 *
 * A domain:delete without domain-ext deletes the domain at once (Table 71), so the mode is
 * always explicit: build the DTO with scheduled(), cancelScheduled() or immediate().
 */
final readonly class EuridDomainDeleteData
{
    /** §6.8.1: the deletion date cannot be more than 10 years in the future (2306). */
    public const int MAX_YEARS_AHEAD = 10;

    private function __construct(
        public string $name,
        public EuridDomainDeleteMode $mode,
        public ?\DateTimeImmutable $deletionDate = null,
    ) {
    }

    /**
     * Schedules the deletion: the domain goes into quarantine (40 days) at the first deletion
     * job after $deletionDate, or at the next one if the date is in the past. A new date
     * replaces the previous one. EURid runs scheduled operations in Belgian time (CET/CEST):
     * the date is sent in UTC, so pass it with its time zone.
     *
     * @throws \InvalidArgumentException If the date is more than 10 years in the future.
     */
    public static function scheduled(string $name, \DateTimeImmutable $deletionDate): self
    {
        $limit = new \DateTimeImmutable(sprintf('+%d years', self::MAX_YEARS_AHEAD));
        if ($deletionDate > $limit) {
            throw new \InvalidArgumentException(sprintf(
                'EURid domain delete: the deletion date cannot be more than %d years in the future (2306).',
                self::MAX_YEARS_AHEAD,
            ));
        }

        return new self($name, EuridDomainDeleteMode::Scheduled, $deletionDate);
    }

    /**
     * Clears the scheduled deletion date (§6.8.5); only before the domain is in quarantine.
     */
    public static function cancelScheduled(string $name): self
    {
        return new self($name, EuridDomainDeleteMode::CancelScheduled);
    }

    /**
     * Deletes the domain at once: it goes into quarantine immediately (Table 71).
     */
    public static function immediate(string $name): self
    {
        return new self($name, EuridDomainDeleteMode::Immediate);
    }
}
