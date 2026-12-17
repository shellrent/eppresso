<?php

declare(strict_types=1);

namespace Eppresso\Model;

/**
 * Transfer codes (authInfo) as RFC 9154 §4.1 asks: generated with a secure random source, with at
 * least 128 bits of entropy, set only for a transfer and removed afterwards.
 */
final class AuthInfo
{
    /** Printable ASCII without the space (0x21-0x7E): 94 characters, about 6.55 bits each. */
    private const string ALPHABET = '!"#$%&\'()*+,-./0123456789:;<=>?@ABCDEFGHIJKLMNOPQRSTUVWXYZ[\\]^_`'
        . 'abcdefghijklmnopqrstuvwxyz{|}~';

    /** 128 bits of entropy over 94 characters (RFC 9154 §4.1). */
    public const int DEFAULT_LENGTH = 20;

    /**
     * A random transfer code with an upper-case and a lower-case letter, a digit and a symbol,
     * since registries may refuse weaker-looking codes (2202, RFC 9154 §5.2).
     *
     * @param int $length 20 (128 bits) or more.
     * @throws \InvalidArgumentException If $length is below 20.
     * @throws \Random\RandomException  If no secure random source is available.
     */
    public static function generate(int $length = self::DEFAULT_LENGTH): string
    {
        if ($length < self::DEFAULT_LENGTH) {
            throw new \InvalidArgumentException(sprintf(
                'A secure transfer code needs at least %d characters (128 bits, RFC 9154 §4.1).',
                self::DEFAULT_LENGTH,
            ));
        }

        $last = strlen(self::ALPHABET) - 1;
        do {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= self::ALPHABET[random_int(0, $last)];
            }
        } while (
            preg_match('/[A-Z]/', $code) !== 1
            || preg_match('/[a-z]/', $code) !== 1
            || preg_match('/\d/', $code) !== 1
            || preg_match('/[^A-Za-z\d]/', $code) !== 1
        );

        return $code;
    }
}
