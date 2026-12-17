<?php

declare(strict_types=1);

namespace Eppresso\Validator\It;

use Eppresso\Enum\HostAddressType;
use Eppresso\Model\Nameserver;
use Eppresso\Model\SecDns\DsData;

/**
 * Client-side checks of the Registro.it domain rules (Technical Guidelines v4.0, §3.1.2.1,
 * §3.2.2.1, §3.3.1 and the parameters of §6.11), so that a request fails with a clear message
 * instead of a reason code.
 *
 * Rules that need the current state of the domain (statuses, the name servers already
 * associated) are left to the server.
 */
final class ItDomainValidator
{
    /** §6.11 MIN_NS. */
    public const int MIN_NAMESERVERS = 2;

    /** §6.11 MAX_NS. */
    public const int MAX_NAMESERVERS = 6;

    /** §6.11 MIN_PWAUTHINFO_LENGTH. */
    public const int MIN_AUTH_INFO_LENGTH = 8;

    /** §6.11 MAX_PWAUTHINFO_LENGTH. */
    public const int MAX_AUTH_INFO_LENGTH = 32;

    /** §6.11 MAX_DS_IN_CREATE. */
    public const int MAX_DS_IN_CREATE = 1;

    /** §6.11 MAX_DS_IN_UPDATE: DS records of a domain after an update. */
    public const int MAX_DS_IN_UPDATE = 2;

    /** DS algorithms accepted by Registro.it (§5.1). */
    public const array DS_ALGORITHMS = [3, 5, 6, 7, 8, 10, 12, 13, 14];

    /** DS digest types accepted by Registro.it (§5.1), with the length of the digest in hex digits. */
    public const array DS_DIGEST_LENGTHS = [
        1 => 40, // SHA-1
        2 => 64, // SHA-256
        3 => 64, // GOST R 34.11-94
        4 => 96, // SHA-384
    ];

    /**
     * Checks DS records against §5.1 and §5.11: key tag 0-65535, an accepted algorithm and
     * digest type, a hexadecimal digest of the length of its type, no record listed twice.
     *
     * @param array<DsData> $dsData
     * @throws \InvalidArgumentException If a record breaks a rule.
     */
    public static function assertDsData(array $dsData, string $command): void
    {
        $seen = [];
        foreach ($dsData as $ds) {
            $label = sprintf('the DS record with key tag %d', $ds->keyTag);
            if ($ds->keyData !== null) {
                self::fail($command, sprintf('%s: keyData is not accepted (DS Data Interface, §5.3)', $label));
            }
            if ($ds->keyTag < 0 || $ds->keyTag > 65535) {
                self::fail($command, sprintf('%s: the key tag must be 0-65535', $label));
            }
            if (!in_array($ds->alg, self::DS_ALGORITHMS, true)) {
                self::fail($command, sprintf(
                    '%s: algorithm %d is not accepted (accepted: %s)',
                    $label,
                    $ds->alg,
                    implode(', ', self::DS_ALGORITHMS),
                ));
            }
            $length = self::DS_DIGEST_LENGTHS[$ds->digestType] ?? null;
            if ($length === null) {
                self::fail($command, sprintf(
                    '%s: digest type %d is not accepted (accepted: %s)',
                    $label,
                    $ds->digestType,
                    implode(', ', array_keys(self::DS_DIGEST_LENGTHS)),
                ));
            }
            if (preg_match('/^[0-9a-fA-F]{' . $length . '}$/', $ds->digest) !== 1) {
                self::fail($command, sprintf(
                    '%s: digest type %d needs a digest of %d hexadecimal digits',
                    $label,
                    $ds->digestType,
                    $length,
                ));
            }

            $key = implode('|', [$ds->keyTag, $ds->alg, $ds->digestType, strtolower($ds->digest)]);
            if (isset($seen[$key])) {
                self::fail($command, sprintf('%s is listed twice', $label));
            }
            $seen[$key] = true;
        }
    }

    /**
     * Checks the length of a domain authInfo, in characters.
     *
     * @throws \InvalidArgumentException If it is shorter than 8 or longer than 32 characters.
     */
    public static function assertAuthInfo(string $authInfo, string $command): void
    {
        $length = (int) preg_match_all('/./su', $authInfo);
        if ($length < self::MIN_AUTH_INFO_LENGTH || $length > self::MAX_AUTH_INFO_LENGTH) {
            throw new \InvalidArgumentException(sprintf(
                'Registro.it %s requires an authInfo of %d to %d characters, %d given.',
                $command,
                self::MIN_AUTH_INFO_LENGTH,
                self::MAX_AUTH_INFO_LENGTH,
                $length,
            ));
        }
    }

    /**
     * Checks name servers sent as hostAttr: no duplicate names or addresses (reason codes 9004
     * and 7002), and glue only for the hosts subordinate to the domain, with one IPv4 address
     * and at most one IPv6 address (§6.11 MIN_IP and MAX_IP, reason codes 7005-7007 and 9048).
     *
     * @param array<Nameserver> $nameservers
     * @throws \InvalidArgumentException If a name server breaks a rule.
     */
    public static function assertNameservers(string $domain, array $nameservers, string $command): void
    {
        $names     = [];
        $addresses = [];
        foreach ($nameservers as $ns) {
            $name = self::normalize($ns->hostName);
            if (isset($names[$name])) {
                self::fail($command, sprintf('the name server %s is listed twice', $ns->hostName));
            }
            $names[$name] = true;

            $v4 = $v6 = 0;
            foreach ($ns->addresses as $address) {
                $address->type === HostAddressType::V4 ? $v4++ : $v6++;

                $key = strtolower($address->address);
                if (isset($addresses[$key])) {
                    self::fail($command, sprintf('the IP address %s is listed twice', $address->address));
                }
                $addresses[$key] = true;
            }

            if (!self::isSubordinate($ns->hostName, $domain)) {
                if ($ns->addresses !== []) {
                    self::fail($command, sprintf(
                        'the name server %s is not subordinate to %s: send it without IP addresses',
                        $ns->hostName,
                        $domain,
                    ));
                }
                continue;
            }

            if ($v4 !== 1 || $v6 > 1) {
                self::fail($command, sprintf(
                    'the name server %s is subordinate to %s: it needs one IPv4 address and at most one IPv6 '
                    . 'address, %d IPv4 and %d IPv6 given',
                    $ns->hostName,
                    $domain,
                    $v4,
                    $v6,
                ));
            }
        }
    }

    /**
     * Checks a list of names for duplicates, compared without case and trailing dot.
     *
     * @param array<string> $names
     * @throws \InvalidArgumentException If a name is listed twice.
     */
    public static function assertNoDuplicateNames(array $names, string $command): void
    {
        $seen = [];
        foreach ($names as $name) {
            $key = self::normalize($name);
            if (isset($seen[$key])) {
                self::fail($command, sprintf('the name server %s is listed twice', $name));
            }
            $seen[$key] = true;
        }
    }

    /**
     * True when $host is in the zone of $domain, e.g. ns1.esempio.it for esempio.it.
     */
    public static function isSubordinate(string $host, string $domain): bool
    {
        $host   = self::normalize($host);
        $domain = self::normalize($domain);

        return $host === $domain || str_ends_with($host, '.' . $domain);
    }

    private static function normalize(string $name): string
    {
        return mb_strtolower(rtrim(trim($name), '.'));
    }

    /**
     * @return never
     * @throws \InvalidArgumentException
     */
    private static function fail(string $command, string $reason): never
    {
        throw new \InvalidArgumentException(sprintf('Registro.it %s: %s.', $command, $reason));
    }
}
