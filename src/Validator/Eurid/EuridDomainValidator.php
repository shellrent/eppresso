<?php

declare(strict_types=1);

namespace Eppresso\Validator\Eurid;

use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\DomainUpdateData;
use Eppresso\Enum\ContactType;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Model\ContactReference;
use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;
use Eppresso\Model\SecDns\KeyData;
use Eppresso\Model\SecDns\SecDnsUpdateData;

/**
 * Client-side checks of the EURid domain rules (Registration Guidelines Part 2, June 2026,
 * Table 35 and §6.3, §6.5 and §6.6), so that a request fails with a clear message instead of a
 * 2102, 2306 or 2308 result code.
 *
 * Rules that need the current state of the domain (locks, contacts already linked) are left to
 * the server.
 */
final class EuridDomainValidator
{
    /** Table 35: at most 10 years. */
    public const int MAX_PERIOD_YEARS = 10;

    /** Table 35: in months, a multiple of 12 up to 96 (EPP allows at most two digits). */
    public const int MAX_PERIOD_MONTHS = 96;

    /** §6.3.2: at most 9 different name servers. */
    public const int MAX_NAMESERVERS = 9;

    /** §6.3.2: at most 36 glue records per domain. */
    public const int MAX_GLUE_RECORDS = 36;

    /** §5.1.2: at most 5 on-site contacts per domain. */
    public const int MAX_ONSITE_CONTACTS = 5;

    /** §5.1.2: at most 9 technical contacts per domain. */
    public const int MAX_TECH_CONTACTS = 9;

    /** §6.3.2: at most 9 name server groups. */
    public const int MAX_NSGROUPS = 9;

    /** §6.3.2: at most 4 DNSSEC keys per domain (and per key group). */
    public const int MAX_KEYS = 4;

    /** §6.3.2: DNSKEY flags, 256 (ZSK) or 257 (KSK). */
    public const array KEY_FLAGS = [256, 257];

    /** §6.3.2: DNSKEY protocol. */
    public const int KEY_PROTOCOL = 3;

    /** §6.3.2: accepted DNSSEC algorithms. */
    public const array KEY_ALGORITHMS = [3, 5, 6, 7, 8, 10, 13, 14, 15, 16];

    /** §6.3.2: at most 4096 base64 characters, spaces removed. */
    public const int MAX_PUBLIC_KEY_LENGTH = 4096;

    /** domain-ext:registrarReference: Latin letters, digits, "+", "-", "/" and "_", at most 255. */
    private const string REGISTRAR_REFERENCE_PATTERN = '#^[A-Za-z0-9+\-/_]{1,255}$#';

    /**
     * Period of a create or a renew: 1-10 years, or 12-96 months in multiples of 12 (2306).
     *
     * @throws \InvalidArgumentException If the period is not accepted.
     */
    public static function assertPeriod(string $command, Period $period): void
    {
        $valid = match ($period->unit) {
            PeriodUnit::Year  => $period->value >= 1 && $period->value <= self::MAX_PERIOD_YEARS,
            PeriodUnit::Month => $period->value >= 12
                && $period->value <= self::MAX_PERIOD_MONTHS
                && $period->value % 12 === 0,
        };

        if (!$valid) {
            self::fail($command, sprintf(
                'the period must be 1-%d years or 12-%d months in multiples of 12, %d%s given (2306)',
                self::MAX_PERIOD_YEARS,
                self::MAX_PERIOD_MONTHS,
                $period->value,
                $period->unit->value,
            ));
        }
    }

    /**
     * @param array<string> $onsiteContacts
     * @param array<string> $nsgroups
     * @throws \InvalidArgumentException If the domain breaks a §6.3 rule.
     */
    public static function assertCreate(
        DomainCreateData $domain,
        array $onsiteContacts,
        array $nsgroups,
        ?string $registrarReference,
    ): void {
        self::assertPeriod('domain create', $domain->period);

        if ($domain->adminContact !== null) {
            self::fail('domain create', 'there is no admin contact (2102)');
        }

        if ($domain->billingContact === null) {
            self::fail('domain create', 'a billing contact is required (2003)');
        }

        if ($domain->techContact === null && $onsiteContacts === []) {
            self::fail('domain create', 'a tech contact or an on-site contact is required (2003)');
        }

        self::assertNameservers('domain create', $domain->nameservers);
        self::assertGroups('domain create', $onsiteContacts, $nsgroups);
        self::assertRegistrarReference('domain create', $registrarReference);
    }

    /**
     * @param array<string> $addOnsiteContacts
     * @param array<string> $addNsgroups
     * @throws \InvalidArgumentException If the update breaks a §6.5 rule.
     */
    public static function assertUpdate(
        DomainUpdateData $domain,
        array $addOnsiteContacts,
        array $addNsgroups,
        ?string $newRegistrarReference,
    ): void {
        if ($domain->addStatuses !== [] || $domain->remStatuses !== []) {
            self::fail('domain update', 'domain statuses cannot be updated (2102)');
        }

        if ($domain->newAuthInfo !== null) {
            self::fail('domain update', 'the domain authInfo is not used; transfer codes come from a domain info');
        }

        foreach ([...$domain->addContacts, ...$domain->remContacts] as $contact) {
            self::assertTechContact($contact);
        }

        if (count($domain->addContacts) > self::MAX_TECH_CONTACTS) {
            self::fail('domain update', sprintf('at most %d tech contacts (2308)', self::MAX_TECH_CONTACTS));
        }

        self::assertNameservers('domain update', $domain->addNameservers);
        self::assertGroups('domain update', $addOnsiteContacts, $addNsgroups);
        self::assertRegistrarReference('domain update', $newRegistrarReference);
    }

    /**
     * @param list<string>            $techContacts
     * @param list<string>            $onsiteContacts
     * @param list<string|Nameserver> $nameservers
     * @param list<string>            $nsgroups
     * @throws \InvalidArgumentException If the transfer request breaks a rule of §6.7.4.
     */
    public static function assertTransferRequest(
        string $authInfo,
        string $registrant,
        string $billingContact,
        array $techContacts,
        array $onsiteContacts,
        array $nameservers,
        array $nsgroups,
        ?Period $period,
        ?string $registrarReference,
    ): void {
        if (trim($authInfo) === '') {
            self::fail('domain transfer', 'the transfer code (authInfo) is required (2202)');
        }

        if (trim($registrant) === '') {
            self::fail('domain transfer', 'the registrant is required (2003)');
        }

        if (trim($billingContact) === '') {
            self::fail('domain transfer', 'a billing contact is required (2003)');
        }

        if ($techContacts === [] && $onsiteContacts === []) {
            self::fail('domain transfer', 'a tech contact or an on-site contact is required (2003)');
        }

        if (count($techContacts) > self::MAX_TECH_CONTACTS) {
            self::fail('domain transfer', sprintf('at most %d tech contacts (2308)', self::MAX_TECH_CONTACTS));
        }

        if (count(array_unique($techContacts)) !== count($techContacts)) {
            self::fail('domain transfer', 'duplicate tech contacts (2308)');
        }

        if ($period !== null) {
            self::assertPeriod('domain transfer', $period);
        }

        self::assertNameservers('domain transfer', $nameservers);
        self::assertGroups('domain transfer', $onsiteContacts, $nsgroups);
        self::assertRegistrarReference('domain transfer', $registrarReference);
    }

    /**
     * Keys of a create or a transfer (§6.3.2, §6.7.4, Key Data Interface only).
     *
     * @param array<KeyData> $keyData
     * @throws \InvalidArgumentException If a key breaks a rule, or keys go with a key group (2308).
     */
    public static function assertKeyData(string $command, array $keyData, ?string $keygroup): void
    {
        if ($keyData !== [] && $keygroup !== null) {
            self::fail($command, 'a domain uses either DNSSEC keys or a key group, not both (2308)');
        }

        self::assertKeys($command, $keyData);
    }

    /**
     * The secDNS:update of a domain update (§6.5.3): keys only, no maxSigLife.
     *
     * @throws \InvalidArgumentException If the update uses DS records or maxSigLife (2102), breaks a key rule, or
     *                                   adds keys together with a key group (2308).
     */
    public static function assertSecDnsUpdate(SecDnsUpdateData $secDns, ?string $addKeygroup): void
    {
        if ($secDns->addDsData !== [] || $secDns->remDsData !== []) {
            self::fail('domain update', 'EURid supports only the Key Data Interface: use keys, not DS records (2102)');
        }

        if ($secDns->maxSigLife !== null) {
            self::fail('domain update', 'maxSigLife is not supported (2102)');
        }

        if ($secDns->addKeyData !== [] && $addKeygroup !== null) {
            self::fail('domain update', 'a domain uses either DNSSEC keys or a key group, not both (2308)');
        }

        self::assertKeys('domain update', $secDns->addKeyData);
        self::assertKeys('domain update', $secDns->remKeyData);
    }

    /**
     * @param array<KeyData> $keyData
     */
    private static function assertKeys(string $command, array $keyData): void
    {
        if (count($keyData) > self::MAX_KEYS) {
            self::fail($command, sprintf('at most %d DNSSEC keys', self::MAX_KEYS));
        }

        $seen = [];
        foreach ($keyData as $key) {
            if (!in_array($key->flags, self::KEY_FLAGS, true)) {
                self::fail($command, sprintf(
                    'the key flags must be 256 (ZSK) or 257 (KSK), %d given (2005)',
                    $key->flags,
                ));
            }

            if ($key->protocol !== self::KEY_PROTOCOL) {
                self::fail($command, sprintf('the key protocol must be 3, %d given (2005)', $key->protocol));
            }

            if (!in_array($key->alg, self::KEY_ALGORITHMS, true)) {
                self::fail($command, sprintf(
                    'algorithm %d is not accepted (accepted: %s) (2005)',
                    $key->alg,
                    implode(', ', self::KEY_ALGORITHMS),
                ));
            }

            $pubKey = (string) preg_replace('/\s+/', '', $key->pubKey);
            if ($pubKey === '' || base64_decode($pubKey, true) === false) {
                self::fail($command, 'the public key must be base64 (2005)');
            }

            if (strlen($pubKey) > self::MAX_PUBLIC_KEY_LENGTH) {
                self::fail($command, sprintf(
                    'the public key is longer than %d base64 characters',
                    self::MAX_PUBLIC_KEY_LENGTH,
                ));
            }

            $id = $key->flags . '/' . $key->alg . '/' . $pubKey;
            if (isset($seen[$id])) {
                self::fail($command, 'the same key is listed twice (2308)');
            }
            $seen[$id] = true;
        }
    }

    private static function assertTechContact(ContactReference $contact): void
    {
        if ($contact->type !== ContactType::Tech) {
            self::fail('domain update', sprintf(
                'only tech contacts can be added or removed, "%s" given (2102)',
                $contact->type->value,
            ));
        }
    }

    /**
     * @param array<string|Nameserver> $nameservers
     */
    private static function assertNameservers(string $command, array $nameservers): void
    {
        $names = [];
        $glue  = 0;
        foreach ($nameservers as $nameserver) {
            $names[] = strtolower(is_string($nameserver) ? $nameserver : $nameserver->hostName);
            $glue   += is_string($nameserver) ? 0 : count($nameserver->addresses);
        }

        if (count(array_unique($names)) > self::MAX_NAMESERVERS) {
            self::fail($command, sprintf('at most %d name servers', self::MAX_NAMESERVERS));
        }

        if ($glue > self::MAX_GLUE_RECORDS) {
            self::fail($command, sprintf('at most %d glue records', self::MAX_GLUE_RECORDS));
        }
    }

    /**
     * @param array<string> $onsiteContacts
     * @param array<string> $nsgroups
     */
    private static function assertGroups(string $command, array $onsiteContacts, array $nsgroups): void
    {
        if (count($onsiteContacts) > self::MAX_ONSITE_CONTACTS) {
            self::fail($command, sprintf('at most %d on-site contacts (2308)', self::MAX_ONSITE_CONTACTS));
        }

        if (count($nsgroups) > self::MAX_NSGROUPS) {
            self::fail($command, sprintf('at most %d name server groups', self::MAX_NSGROUPS));
        }

        if (count(array_unique($onsiteContacts)) !== count($onsiteContacts)) {
            self::fail($command, 'duplicate on-site contacts (2308)');
        }

        if (count(array_unique($nsgroups)) !== count($nsgroups)) {
            self::fail($command, 'duplicate name server groups (2308)');
        }
    }

    private static function assertRegistrarReference(string $command, ?string $reference): void
    {
        if ($reference !== null && preg_match(self::REGISTRAR_REFERENCE_PATTERN, $reference) !== 1) {
            self::fail($command, sprintf(
                'the registrar reference "%s" must be 1-255 Latin letters, digits, "+", "-", "/" or "_"',
                $reference,
            ));
        }
    }

    private static function fail(string $command, string $reason): never
    {
        throw new \InvalidArgumentException(sprintf('EURid %s: %s.', $command, $reason));
    }
}
