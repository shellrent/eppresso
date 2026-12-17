<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain\Dto\Eurid;

use Eppresso\Enum\TransferOp;
use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;
use Eppresso\Model\SecDns\KeyData;
use Eppresso\Validator\Eurid\EuridDomainValidator;

/**
 * DTO for the EURid domain:transfer command (Registration Guidelines Part 2, June 2026, §6.7).
 *
 * EURid accepts only op=request, which needs domain-ext:transfer/request with the contacts of
 * the domain at the new Registrar, and op=query. Build it with request() or query().
 */
final readonly class EuridDomainTransferData
{
    /**
     * @param list<string>              $techContacts
     * @param list<string>              $onsiteContacts
     * @param list<string|Nameserver>   $nameservers
     * @param list<string>              $nsgroups
     * @param list<KeyData>             $keyData
     */
    private function __construct(
        public string $name,
        public TransferOp $op,
        public ?string $authInfo = null,
        public ?Period $period = null,
        public ?string $registrant = null,
        public ?string $billingContact = null,
        public array $techContacts = [],
        public array $onsiteContacts = [],
        public ?string $resellerContact = null,
        public array $nameservers = [],
        public array $nsgroups = [],
        public ?string $keygroup = null,
        public ?string $registrarReference = null,
        public array $keyData = [],
    ) {
    }

    /**
     * Requests the transfer of a domain to this Registrar with the transfer code that the
     * registrant obtained from the current Registrar. The contacts are contacts of this
     * Registrar: a registrant, one billing contact and at least one tech or on-site contact.
     * Name servers, nsgroups and the keygroup depend on the transfer profile (§6.7.3); leave
     * them empty with COPY.
     *
     * @param list<string>            $techContacts   0-9 tech contacts.
     * @param list<string>            $onsiteContacts 0-5 on-site contacts.
     * @param list<string|Nameserver> $nameservers    As in domain create: name servers with glue when needed.
     * @param list<string>            $nsgroups       0-9 name server groups.
     * @param Period|null             $period         1-10 years or 12-96 months in multiples of 12; null
     *                                                keeps the registry default.
     * @param list<KeyData>           $keyData        DNSSEC keys (secDNS:create): at most 4, not with a keygroup.
     * @throws \InvalidArgumentException If the transfer breaks a rule of §6.7.4.
     */
    public static function request(
        string $name,
        string $authInfo,
        string $registrant,
        string $billingContact,
        array $techContacts = [],
        array $onsiteContacts = [],
        ?string $resellerContact = null,
        array $nameservers = [],
        array $nsgroups = [],
        ?string $keygroup = null,
        ?Period $period = null,
        ?string $registrarReference = null,
        array $keyData = [],
    ): self {
        EuridDomainValidator::assertTransferRequest(
            $authInfo,
            $registrant,
            $billingContact,
            $techContacts,
            $onsiteContacts,
            $nameservers,
            $nsgroups,
            $period,
            $registrarReference,
        );
        EuridDomainValidator::assertKeyData('domain transfer', $keyData, $keygroup);

        return new self(
            name:               $name,
            op:                 TransferOp::Request,
            authInfo:           $authInfo,
            period:             $period,
            registrant:         $registrant,
            billingContact:     $billingContact,
            techContacts:       $techContacts,
            onsiteContacts:     $onsiteContacts,
            resellerContact:    $resellerContact,
            nameservers:        $nameservers,
            nsgroups:           $nsgroups,
            keygroup:           $keygroup,
            registrarReference: $registrarReference,
            keyData:            $keyData,
        );
    }

    /**
     * The status of a pending transfer of this Registrar; no period and no authInfo (2102).
     */
    public static function query(string $name): self
    {
        return new self($name, TransferOp::Query);
    }
}
