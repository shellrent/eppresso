<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain\Dto\Eurid;

use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Model\SecDns\KeyData;
use Eppresso\Validator\Eurid\EuridDomainValidator;

/**
 * DTO for the EURid domain:create command (Registration Guidelines Part 2, June 2026, §6.3).
 *
 * Wraps the RFC DomainCreateData with the optional domain-ext:create fields. EURid requires a
 * registrant, a billing contact and a tech or on-site contact; there is no admin contact. The
 * period is 1-10 years or 12-96 months in multiples of 12. The domain-ext extension is only
 * sent when one of its fields is present.
 */
readonly class EuridDomainCreateData
{
    /**
     * @param DomainCreateData $base               RFC domain create fields (billingContact required,
     *                                             adminContact null).
     * @param array<string>    $onsiteContacts     Contact handles with type=onsite (0-5).
     * @param string|null      $resellerContact    Contact handle with type=reseller (0-1).
     * @param array<string>    $nsgroups           Name server group names (0-9).
     * @param string|null      $keygroup           Key group name (0-1).
     * @param string|null      $registrarReference The Registrar's own reference for the domain: Latin
     *                                             letters, digits, "+", "-", "/" and "_", at most 255.
     * @param list<KeyData>    $keyData            DNSSEC keys (secDNS:create, Key Data Interface): at most 4,
     *                                             not together with a keygroup.
     * @throws \InvalidArgumentException If the domain breaks a rule of §6.3.
     */
    public function __construct(
        public DomainCreateData $base,
        public array $onsiteContacts = [],
        public ?string $resellerContact = null,
        public array $nsgroups = [],
        public ?string $keygroup = null,
        public ?string $registrarReference = null,
        public array $keyData = [],
    ) {
        $base->requireRegistrant();
        EuridDomainValidator::assertCreate($base, $onsiteContacts, $nsgroups, $registrarReference);
        EuridDomainValidator::assertKeyData('domain create', $keyData, $keygroup);
    }

    /**
     * Whether any domain-ext:create field is set (the DNSSEC keys go in secDNS:create).
     */
    public function hasExtension(): bool
    {
        return $this->onsiteContacts !== []
            || $this->resellerContact !== null
            || $this->nsgroups !== []
            || $this->keygroup !== null
            || $this->registrarReference !== null;
    }
}
