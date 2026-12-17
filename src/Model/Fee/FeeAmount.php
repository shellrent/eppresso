<?php

declare(strict_types=1);

namespace Eppresso\Model\Fee;

/**
 * Decimal amounts of the fee extension as strings, never floats: validation and exact sums.
 */
final class FeeAmount
{
    /** xs:decimal: optional sign, digits, optional fraction. */
    private const string DECIMAL = '/^([+-]?)(\d*)(?:\.(\d*))?$/';

    /**
     * True for an xs:decimal (e.g. "5", "-5.00", ".5").
     */
    public static function isDecimal(string $value): bool
    {
        return preg_match(self::DECIMAL, $value, $m) === 1 && ($m[2] !== '' || ($m[3] ?? '') !== '');
    }

    /**
     * True for a decimal of zero or more (fee:fee, RFC 8748 §3.4).
     */
    public static function isNonNegative(string $value): bool
    {
        return self::isDecimal($value) && (!str_starts_with($value, '-') || self::isZero($value));
    }

    /**
     * The exact sum of $amounts with the largest scale among them; "0" for none.
     *
     * @param list<string> $amounts
     * @throws \InvalidArgumentException If an amount is not a decimal.
     */
    public static function sum(array $amounts): string
    {
        $scale  = 0;
        $parsed = [];
        foreach ($amounts as $amount) {
            if (!self::isDecimal($amount) || preg_match(self::DECIMAL, $amount, $m) !== 1) {
                throw new \InvalidArgumentException(sprintf('"%s" is not a decimal amount.', $amount));
            }
            $fraction = $m[3] ?? '';
            $scale    = max($scale, strlen($fraction));
            $parsed[] = [$m[1] === '-', ltrim($m[2], '0'), $fraction];
        }

        $positive = '0';
        $negative = '0';
        foreach ($parsed as [$isNegative, $integer, $fraction]) {
            $digits = ($integer . str_pad($fraction, $scale, '0')) ?: '0';
            if ($isNegative) {
                $negative = self::add($negative, $digits);
            } else {
                $positive = self::add($positive, $digits);
            }
        }

        $sign = '';
        if (self::compare($positive, $negative) >= 0) {
            $digits = self::subtract($positive, $negative);
        } else {
            $digits = self::subtract($negative, $positive);
            $sign   = '-';
        }

        $digits = str_pad($digits, $scale + 1, '0', STR_PAD_LEFT);
        $result = $scale > 0
            ? substr($digits, 0, -$scale) . '.' . substr($digits, -$scale)
            : $digits;

        return self::isZero($result) ? $result : $sign . $result;
    }

    private static function isZero(string $value): bool
    {
        return preg_match('/^[+-]?0*\.?0*$/', $value) === 1;
    }

    /** Sum of two non-negative digit strings. */
    private static function add(string $a, string $b): string
    {
        $a     = strrev($a);
        $b     = strrev($b);
        $carry = 0;
        $out   = '';
        for ($i = 0, $n = max(strlen($a), strlen($b)); $i < $n; $i++) {
            $digit = (int) ($a[$i] ?? 0) + (int) ($b[$i] ?? 0) + $carry;
            $out  .= (string) ($digit % 10);
            $carry = intdiv($digit, 10);
        }

        return self::trim(strrev($out . ($carry > 0 ? (string) $carry : '')));
    }

    /** Difference of two non-negative digit strings, $a >= $b. */
    private static function subtract(string $a, string $b): string
    {
        $a      = strrev($a);
        $b      = strrev($b);
        $borrow = 0;
        $out    = '';
        for ($i = 0, $n = strlen($a); $i < $n; $i++) {
            $digit = (int) $a[$i] - (int) ($b[$i] ?? 0) - $borrow;
            $borrow = $digit < 0 ? 1 : 0;
            $out   .= (string) ($digit + 10 * $borrow);
        }

        return self::trim(strrev($out));
    }

    private static function compare(string $a, string $b): int
    {
        return strlen($a) <=> strlen($b) ?: strcmp($a, $b);
    }

    private static function trim(string $digits): string
    {
        return ltrim($digits, '0') ?: '0';
    }
}
