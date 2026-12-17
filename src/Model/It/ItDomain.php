<?php

declare(strict_types=1);

namespace Eppresso\Model\It;

use Eppresso\Model\Domain;
use Eppresso\Model\Nameserver;
use Eppresso\Model\SecDns\DsData;

/**
 * A Registro.it domain: the RFC domain plus the .it extensions of a domain:info response.
 */
readonly class ItDomain
{
    /**
     * @param Domain           $base              The RFC domain data (name, statuses, Registrant ID, etc.).
     * @param ItDomainStatus   $status            The complete .it status: domain:status, rgpStatus and ownStatus.
     * @param list<Nameserver> $nsToValidate      The last DNS configuration submitted for validation
     *                                            (extdom:infNsToValidateData), sent while the domain is in
     *                                            inactive/dnsHold or pendingUpdate; empty otherwise.
     * @param ItContact|null   $registrantContact The Registrant data, returned only when the info is
     *                                            requested with the infContacts extension.
     * @param list<DsData>     $dsData            The validated DS records of a signed domain (secDNS:infData).
     * @param list<DsData>     $dsDataToValidate  The DS records waiting for the DNS check
     *                                            (extsecDNS:infDsOrKeyToValidateData, Guidelines §5.9).
     * @param bool             $removeAllDsToValidate True when the removal of every DS record is waiting for
     *                                            the DNS check (extsecDNS:remAll).
     */
    public function __construct(
        public Domain $base,
        public ItDomainStatus $status,
        public array $nsToValidate = [],
        public ?ItContact $registrantContact = null,
        public array $dsData = [],
        public array $dsDataToValidate = [],
        public bool $removeAllDsToValidate = false,
    ) {
    }
}
