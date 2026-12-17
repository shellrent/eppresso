<?php

declare(strict_types=1);

namespace Eppresso\Model\Eurid;

/**
 * EURid-specific domain data from the domain-ext:infData block of a domain:info reply
 * (domain-ext-2.6, Registration Guidelines Part 2, June 2026, §6.4.3).
 *
 * With the transfer code of a domain of another Registrar, the registry omits the contacts.
 */
readonly class EuridDomainExtData
{
    /**
     * @param bool                    $onHold                  On hold (legal or administrative).
     * @param bool                    $quarantined             In the 40-day quarantine after a deletion.
     * @param array<string>           $onsiteContacts          Contact handles with type=onsite (0-5).
     * @param string|null             $resellerContact         Contact handle with type=reseller (0-1).
     * @param array<string>           $nsgroups                Name server group names linked to the domain.
     * @param string|null             $keygroup                Key group name linked to the domain.
     * @param string|null             $registrarReference      The Registrar's own reference for the domain.
     * @param bool                    $reserved                On the reserved list.
     * @param bool                    $suspended               Suspended (also shown as serverHold).
     * @param bool                    $seized                  Seized.
     * @param bool                    $delayed                 Delayed for delegation in the zone file.
     * @param int|null                $maxExtensionPeriod      Years the registration can still be extended (0-10).
     * @param string|null             $registrantCountry       Country of the registrant (ISO 3166-1).
     * @param string|null             $registrantCountryOfCitizenship Country of citizenship of the registrant.
     * @param \DateTimeImmutable|null $availableDate           When a domain in quarantine becomes available.
     * @param \DateTimeImmutable|null $deletionDate            Scheduled deletion date, before the quarantine.
     * @param \DateTimeImmutable|null $scheduledSuspensionDate Scheduled suspension (registrant validation).
     * @param \DateTimeImmutable|null $scheduledWithdrawalDate Scheduled withdrawal.
     */
    public function __construct(
        public bool $onHold,
        public bool $quarantined,
        public array $onsiteContacts = [],
        public ?string $resellerContact = null,
        public array $nsgroups = [],
        public ?string $keygroup = null,
        public ?string $registrarReference = null,
        public bool $reserved = false,
        public bool $suspended = false,
        public bool $seized = false,
        public bool $delayed = false,
        public ?int $maxExtensionPeriod = null,
        public ?string $registrantCountry = null,
        public ?string $registrantCountryOfCitizenship = null,
        public ?\DateTimeImmutable $availableDate = null,
        public ?\DateTimeImmutable $deletionDate = null,
        public ?\DateTimeImmutable $scheduledSuspensionDate = null,
        public ?\DateTimeImmutable $scheduledWithdrawalDate = null,
    ) {
    }
}
