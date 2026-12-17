<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain\Dto\It;

use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Model\SecDns\DsData;

/**
 * DTO for the .it-specific domain:create command.
 *
 * Wraps the RFC DomainCreateData; domain:create for .it has no extdom extension.
 *
 * .it-specific constraints (Technical Guidelines v4.0, enforced by ItDomainCreate):
 * - 2 to 6 nameservers, always sent as hostAttr (not hostObj).
 * - Only the Registrant: adminContact, techContact and billingContact must be null.
 * - The domain authInfo is mandatory, 8 to 32 characters.
 */
readonly class ItDomainCreateData
{
    /**
     * @param DomainCreateData $base   The RFC domain create data.
     *                                 Nameservers are always serialized as hostAttr.
     * @param DsData|null      $dsData The DS record of a signed domain (secDNS:create, Guidelines §5.5):
     *                                 at most one (MAX_DS_IN_CREATE), for DNSSEC-accredited Registrars.
     */
    public function __construct(
        public DomainCreateData $base,
        public ?DsData $dsData = null,
    ) {
        $base->requireRegistrant();
    }
}
