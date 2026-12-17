<?php

declare(strict_types=1);

namespace Eppresso\Command\ClTrid;

/**
 * The default clTRID: a random UUID v4 (36 characters), optionally after a prefix, e.g.
 * "SHELLRENT-4f0c...".
 */
final readonly class UuidClTridGenerator implements ClTridGeneratorInterface
{
    /** Longest clTRID of RFC 5730 (trIDStringType). */
    public const int MAX_LENGTH = 64;

    /**
     * @throws \InvalidArgumentException If the prefix has whitespace or makes the clTRID too long.
     */
    public function __construct(private string $prefix = '')
    {
        if (preg_match('/\s/', $prefix) === 1 || strlen($prefix) + 36 > self::MAX_LENGTH) {
            throw new \InvalidArgumentException(sprintf(
                'The clTRID prefix must have no whitespace and at most %d characters.',
                self::MAX_LENGTH - 36,
            ));
        }
    }

    /**
     * @throws \Random\RandomException If no secure random source is available.
     */
    public function generate(): string
    {
        $data    = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return $this->prefix . vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
