<?php

declare(strict_types=1);

namespace Eppresso\Model\Eurid;

use Eppresso\Model\Nameserver;
use Eppresso\Model\SecDns\KeyData;

/**
 * The domain-ext:trnData of an EURid transfer query or transfer poll message (Registration
 * Guidelines Part 2, June 2026, §6.7.5, Table 67): the data the domain will have after the
 * transfer and, for a pending transfer, the reason.
 */
readonly class EuridTransferDetails
{
    /**
     * @param list<string>     $techContacts
     * @param list<string>     $onsiteContacts
     * @param list<Nameserver> $nameservers
     * @param list<string>     $nsgroups
     * @param string           $reason          Why the transfer is pending (e.g. "RANDOM CHECK").
     * @param list<KeyData>    $keyData         The DNSSEC keys of the transfer (secDNS:infData).
     */
    public function __construct(
        public bool $onHold,
        public bool $reserved,
        public bool $quarantined,
        public bool $suspended,
        public bool $delayed,
        public string $registrant,
        public string $reason,
        public string $registrantCountry,
        public ?string $billingContact = null,
        public array $techContacts = [],
        public array $onsiteContacts = [],
        public ?string $resellerContact = null,
        public array $nameservers = [],
        public array $nsgroups = [],
        public ?string $keygroup = null,
        public ?\DateTimeImmutable $scheduledSuspensionDate = null,
        public ?\DateTimeImmutable $deletionDate = null,
        public ?string $registrantCountryOfCitizenship = null,
        public ?string $registrarReference = null,
        public array $keyData = [],
    ) {
    }
}
