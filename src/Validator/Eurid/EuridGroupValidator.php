<?php

declare(strict_types=1);

namespace Eppresso\Validator\Eurid;

/**
 * Client-side checks of the EURid name server and key groups (Registration Guidelines Part 2,
 * June 2026, §7.3.2, §7.5.2, §8.4.2, §8.6.2), so that a request fails with a clear message
 * instead of a 2005 or 2308 result code. The keys follow EuridDomainValidator.
 */
final class EuridGroupValidator
{
    /** §7.3.2: at most 9 name servers in a group. */
    public const int MAX_NAMESERVERS = 9;

    /** Name of a new group: 1-50 characters from [a-z0-9.-], not only dots. */
    private const string NEW_NAME_PATTERN = '/^(?!\.+$)[a-z0-9.\-]{1,50}$/';

    /** Name of an existing group: older name server groups may contain "_" (§7.1). */
    private const string NAME_PATTERN = '/^(?!\.+$)[a-z0-9.\-_]{1,50}$/';

    /**
     * @throws \InvalidArgumentException If the name of a new group is invalid (2005).
     */
    public static function assertNewName(string $command, string $name): void
    {
        if (preg_match(self::NEW_NAME_PATTERN, $name) !== 1) {
            self::fail($command, sprintf(
                'the name "%s" must be 1-50 characters from a-z, 0-9, "-" and ".", not only dots (2005)',
                $name,
            ));
        }
    }

    /**
     * @throws \InvalidArgumentException If the name of an existing group is invalid (2005).
     */
    public static function assertName(string $command, string $name): void
    {
        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            self::fail($command, sprintf(
                'the name "%s" must be 1-50 characters from a-z, 0-9, "-", "." and "_" (2005)',
                $name,
            ));
        }
    }

    /**
     * @param list<string> $nameservers
     * @throws \InvalidArgumentException If there are more than 9 name servers, a name is not 4-255 characters
     *                                   long, or a name is listed twice (2308).
     */
    public static function assertNameservers(string $command, array $nameservers): void
    {
        if (count($nameservers) > self::MAX_NAMESERVERS) {
            self::fail($command, sprintf('at most %d name servers', self::MAX_NAMESERVERS));
        }

        $seen = [];
        foreach ($nameservers as $nameserver) {
            $length = mb_strlen($nameserver);
            if ($length < 4 || $length > 255) {
                self::fail($command, sprintf('the name server "%s" must be 4-255 characters long', $nameserver));
            }

            $key = mb_strtolower($nameserver);
            if (isset($seen[$key])) {
                self::fail($command, sprintf('the name server "%s" is listed twice (2308)', $nameserver));
            }
            $seen[$key] = true;
        }
    }

    private static function fail(string $command, string $reason): never
    {
        throw new \InvalidArgumentException(sprintf('EURid %s: %s.', $command, $reason));
    }
}
