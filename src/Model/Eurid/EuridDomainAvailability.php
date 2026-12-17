<?php

declare(strict_types=1);

namespace Eppresso\Model\Eurid;

use Eppresso\Enum\DomainStatus;

/**
 * The result of an EURid domain:check for one name (Registration Guidelines Part 2, June 2026,
 * §6.2.3): the RFC availability and reason (registered, quarantine, withdrawn, reserved,
 * blocked...) with the EURid extensions.
 */
readonly class EuridDomainAvailability
{
    /**
     * @param list<DomainStatus> $statuses       Statuses of a registered domain (domain-ext:chkData), e.g. the
     *                                           locks; unknown values are skipped.
     * @param list<string>       $blockedBy      Domains that block this one as homoglyphs (homoglyph:chkData).
     * @param \DateTimeImmutable|null $availableDate When a domain in quarantine becomes available.
     * @param EuridIdnName|null  $idn            ACE and Unicode forms of an IDN (idn:mapping).
     */
    public function __construct(
        public string $name,
        public bool $available,
        public ?string $reason = null,
        public ?\DateTimeImmutable $availableDate = null,
        public array $statuses = [],
        public array $blockedBy = [],
        public ?EuridIdnName $idn = null,
    ) {
    }
}
