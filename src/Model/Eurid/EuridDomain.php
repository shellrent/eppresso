<?php

declare(strict_types=1);

namespace Eppresso\Model\Eurid;

use Eppresso\Model\Domain;
use Eppresso\Model\SecDns\KeyData;

/**
 * EURid domain: RFC domain data composed with EURid-specific extension data.
 *
 * Parsed from a domain:info response that includes a domain-ext:infData block.
 */
readonly class EuridDomain
{
    /**
     * @param EuridTransferCode|null $transferCode The transfer authorisation code when one exists
     *                                             (domain:pw), with its validity (authInfo-1.1).
     * @param list<KeyData>          $keyData      The DNSSEC keys linked to the domain (secDNS:infData), not
     *                                             those of its key group.
     * @param EuridIdnName|null      $idn          The ACE and Unicode forms of an IDN (idn:mapping).
     */
    public function __construct(
        public Domain $base,
        public ?EuridDomainExtData $extData = null,
        public ?EuridTransferCode $transferCode = null,
        public array $keyData = [],
        public ?EuridIdnName $idn = null,
    ) {
    }
}
