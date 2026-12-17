<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain\Dto\Eurid;

use Eppresso\Command\Domain\Dto\DomainUpdateData;
use Eppresso\Model\SecDns\SecDnsUpdateData;
use Eppresso\Validator\Eurid\EuridDomainValidator;

/**
 * DTO for the EURid domain:update command (Registration Guidelines Part 2, June 2026, §6.5).
 *
 * Wraps the RFC DomainUpdateData with the optional domain-ext:update fields. Only tech contacts
 * can be added or removed in the RFC part; statuses and the domain authInfo cannot be updated.
 * At least one RFC or EURid change must be specified.
 */
readonly class EuridDomainUpdateData
{
    /**
     * @param DomainUpdateData $base                  RFC domain update fields.
     * @param array<string>    $addOnsiteContacts     Contact handles to add with type=onsite.
     * @param array<string>    $remOnsiteContacts     Contact handles to remove with type=onsite.
     * @param string|null      $addResellerContact    Reseller contact handle to add.
     * @param string|null      $remResellerContact    Reseller contact handle to remove.
     * @param array<string>    $addNsgroups           Name server group names to add.
     * @param array<string>    $remNsgroups           Name server group names to remove.
     * @param string|null      $addKeygroup           Key group name to add.
     * @param string|null      $remKeygroup           Key group name to remove.
     * @param string|null      $newRegistrarReference New Registrar reference (null = no change).
     * @param SecDnsUpdateData|null $secDns           DNSSEC keys to add or remove, or removeAll (secDNS:update,
     *                                                Key Data Interface only; the key group is not removed).
     * @throws \InvalidArgumentException If the update breaks a rule of §6.5.
     */
    public function __construct(
        public DomainUpdateData $base,
        public array $addOnsiteContacts = [],
        public array $remOnsiteContacts = [],
        public ?string $addResellerContact = null,
        public ?string $remResellerContact = null,
        public array $addNsgroups = [],
        public array $remNsgroups = [],
        public ?string $addKeygroup = null,
        public ?string $remKeygroup = null,
        public ?string $newRegistrarReference = null,
        public ?SecDnsUpdateData $secDns = null,
    ) {
        EuridDomainValidator::assertUpdate($base, $addOnsiteContacts, $addNsgroups, $newRegistrarReference);
        if ($secDns !== null) {
            EuridDomainValidator::assertSecDnsUpdate($secDns, $addKeygroup);
        }
    }

    public function hasExtensionAdd(): bool
    {
        return $this->addOnsiteContacts !== []
            || $this->addResellerContact !== null
            || $this->addNsgroups !== []
            || $this->addKeygroup !== null;
    }

    public function hasExtensionRem(): bool
    {
        return $this->remOnsiteContacts !== []
            || $this->remResellerContact !== null
            || $this->remNsgroups !== []
            || $this->remKeygroup !== null;
    }
}
