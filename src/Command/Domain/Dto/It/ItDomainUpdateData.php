<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain\Dto\It;

use Eppresso\Enum\DomainStatus;
use Eppresso\Enum\It\ItDomainUpdateOperation;
use Eppresso\Model\Nameserver;
use Eppresso\Model\SecDns\SecDnsUpdateData;
use Eppresso\Validator\It\ItDomainValidator;

/**
 * A Registro.it domain update (Technical Guidelines v4.0, §3.2.2 and §3.3).
 *
 * The registry accepts one operation per update: name servers and DS records, statuses,
 * Registrant or restore (reason code 9041); a new authInfo can go with any of them, or alone. Each operation has its
 * own named constructor, so an update that combines them cannot be built.
 */
final readonly class ItDomainUpdateData
{
    /** The statuses a Registrar can add or remove (§2.3.1). */
    public const array CLIENT_STATUSES = [
        DomainStatus::ClientHold,
        DomainStatus::ClientTransferProhibited,
        DomainStatus::ClientUpdateProhibited,
        DomainStatus::ClientDeleteProhibited,
    ];

    /**
     * @param list<Nameserver>   $addNameservers
     * @param list<string>       $removeNameservers
     * @param list<DomainStatus> $addStatuses
     * @param list<DomainStatus> $removeStatuses
     */
    private function __construct(
        public string $name,
        public ItDomainUpdateOperation $operation,
        public array $addNameservers = [],
        public array $removeNameservers = [],
        public array $addStatuses = [],
        public array $removeStatuses = [],
        public ?string $newRegistrant = null,
        public ?string $newAuthInfo = null,
        public ?SecDnsUpdateData $dsRecords = null,
    ) {
        if ($newAuthInfo !== null) {
            ItDomainValidator::assertAuthInfo($newAuthInfo, 'domain:update');
        }
        if ($dsRecords !== null) {
            self::assertDsRecords($dsRecords);
        }
    }

    /**
     * Adds and removes name servers (§3.2.2). $add are sent as hostAttr, with the addresses
     * of the hosts subordinate to the domain; $remove are host names, sent without addresses.
     *
     * - Domain in inactive/dnsHold: send the whole new configuration in $add, $remove empty.
     * - Domain in ok or pendingUpdate: $add and $remove are the differences from the last
     *   validated configuration.
     * - New addresses of a subordinate host: the host in both $add (with the new addresses)
     *   and $remove.
     * - Going back to the validated configuration during pendingUpdate: all its hosts in both.
     *
     * The domain goes to pendingUpdate until the DNS check of the new configuration. DS
     * records can change in the same update (§3.2.2, DNSSEC-accredited Registrars).
     *
     * @param array<Nameserver|string> $add    Strings are host names without addresses.
     * @param array<string>            $remove
     * @throws \InvalidArgumentException If both lists are empty, $add has more than 6 hosts, a list has
     *                                   duplicates, the glue breaks the rules of §6.11, or the DS
     *                                   records break the rules of dsRecords().
     */
    public static function nameservers(
        string $name,
        array $add = [],
        array $remove = [],
        ?string $newAuthInfo = null,
        ?SecDnsUpdateData $dsRecords = null,
    ): self {
        $add = array_values(array_map(
            static fn (Nameserver|string $ns): Nameserver => is_string($ns) ? new Nameserver($ns) : $ns,
            $add,
        ));
        $remove = array_values($remove);

        if ($add === [] && $remove === []) {
            throw new \InvalidArgumentException('Registro.it domain:update: no name server to add or remove.');
        }
        if (count($add) > ItDomainValidator::MAX_NAMESERVERS) {
            throw new \InvalidArgumentException(sprintf(
                'Registro.it domain:update: at most %d name servers, %d given to add.',
                ItDomainValidator::MAX_NAMESERVERS,
                count($add),
            ));
        }
        ItDomainValidator::assertNameservers($name, $add, 'domain:update');
        ItDomainValidator::assertNoDuplicateNames($remove, 'domain:update');

        return new self(
            name:              $name,
            operation:         ItDomainUpdateOperation::Nameservers,
            addNameservers:    $add,
            removeNameservers: $remove,
            newAuthInfo:       $newAuthInfo,
            dsRecords:         $dsRecords,
        );
    }

    /**
     * Adds, replaces or removes the DS records of a signed domain (secDNS:update, Guidelines
     * §5.6), for DNSSEC-accredited Registrars. Use SecDnsUpdateData with addDsData and
     * remDsData, or removeAll to remove every record. The domain goes to pendingUpdate until
     * the DNS check.
     *
     * @throws \InvalidArgumentException If the DS records break the rules of §5.11: maxSigLife is set,
     *                                   more than 2 records are added (MAX_DS_IN_UPDATE), or a
     *                                   record has an invalid key tag, algorithm, digest type or
     *                                   digest, or is listed twice.
     */
    public static function dsRecords(string $name, SecDnsUpdateData $dsRecords, ?string $newAuthInfo = null): self
    {
        return new self(
            name:        $name,
            operation:   ItDomainUpdateOperation::DsRecords,
            newAuthInfo: $newAuthInfo,
            dsRecords:   $dsRecords,
        );
    }

    /**
     * Adds and removes the client statuses clientHold, clientTransferProhibited,
     * clientUpdateProhibited and clientDeleteProhibited (§3.2.2).
     *
     * @param array<DomainStatus> $add
     * @param array<DomainStatus> $remove
     * @throws \InvalidArgumentException If both lists are empty, a status is not a client status, or a
     *                                   status is listed twice (reason codes 9075 and 9076).
     */
    public static function statuses(
        string $name,
        array $add = [],
        array $remove = [],
        ?string $newAuthInfo = null,
    ): self {
        $add    = array_values($add);
        $remove = array_values($remove);

        if ($add === [] && $remove === []) {
            throw new \InvalidArgumentException('Registro.it domain:update: no status to add or remove.');
        }
        foreach ([...$add, ...$remove] as $status) {
            if (!in_array($status, self::CLIENT_STATUSES, true)) {
                throw new \InvalidArgumentException(sprintf(
                    'Registro.it domain:update: a Registrar can add or remove only clientHold, '
                    . 'clientTransferProhibited, clientUpdateProhibited and clientDeleteProhibited, not %s.',
                    $status->value,
                ));
            }
        }
        $all = [...$add, ...$remove];
        if (count(array_unique(array_map(static fn (DomainStatus $s): string => $s->value, $all))) !== count($all)) {
            throw new \InvalidArgumentException('Registro.it domain:update: a status is listed twice.');
        }

        return new self(
            name:           $name,
            operation:      ItDomainUpdateOperation::Statuses,
            addStatuses:    $add,
            removeStatuses: $remove,
            newAuthInfo:    $newAuthInfo,
        );
    }

    /**
     * Changes the Registrant (§3.3). The registry requires a new authInfo, different from the
     * current one, to give to the new Registrant.
     *
     * @throws \InvalidArgumentException If the Registrant ID is empty or the authInfo is not 8 to 32
     *                                   characters.
     */
    public static function registrant(string $name, string $newRegistrant, string $newAuthInfo): self
    {
        if (trim($newRegistrant) === '') {
            throw new \InvalidArgumentException('Registro.it domain:update: the new Registrant ID is empty.');
        }

        return new self(
            name:          $name,
            operation:     ItDomainUpdateOperation::Registrant,
            newRegistrant: $newRegistrant,
            newAuthInfo:   $newAuthInfo,
        );
    }

    /**
     * Restores a deleted domain (rgp:update with restore op="request", §3.7.4): a domain in
     * pendingDelete/redemptionPeriod, or in ok/noRegistrar, inactive/dnsHold/noRegistrar or
     * inactive/noRegistrar for its current Registrar. The domain goes back to the status it had
     * before the delete; the restore is charged. Registro.it needs no restore report.
     *
     * @throws \InvalidArgumentException If the new authInfo is not 8 to 32 characters.
     */
    public static function restore(string $name, ?string $newAuthInfo = null): self
    {
        return new self(
            name:        $name,
            operation:   ItDomainUpdateOperation::Restore,
            newAuthInfo: $newAuthInfo,
        );
    }

    /**
     * Changes only the authInfo (§3.2.2); give the new value to the Registrant.
     *
     * @throws \InvalidArgumentException If the authInfo is not 8 to 32 characters.
     */
    public static function authInfo(string $name, string $newAuthInfo): self
    {
        return new self(
            name:        $name,
            operation:   ItDomainUpdateOperation::AuthInfo,
            newAuthInfo: $newAuthInfo,
        );
    }

    /**
     * @throws \InvalidArgumentException
     */
    private static function assertDsRecords(SecDnsUpdateData $ds): void
    {
        if ($ds->maxSigLife !== null) {
            throw new \InvalidArgumentException('Registro.it domain:update: secDNS maxSigLife is not accepted.');
        }
        if ($ds->hasKeyData()) {
            throw new \InvalidArgumentException(
                'Registro.it domain:update: only DS records are accepted, not keys (DS Data Interface, §5.3).',
            );
        }
        if (count($ds->addDsData) > ItDomainValidator::MAX_DS_IN_UPDATE) {
            throw new \InvalidArgumentException(sprintf(
                'Registro.it domain:update: a domain has at most %d DS records, %d given to add.',
                ItDomainValidator::MAX_DS_IN_UPDATE,
                count($ds->addDsData),
            ));
        }
        ItDomainValidator::assertDsData($ds->addDsData, 'domain:update');
        ItDomainValidator::assertDsData($ds->remDsData, 'domain:update');
    }
}
