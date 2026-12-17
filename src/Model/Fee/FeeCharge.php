<?php

declare(strict_types=1);

namespace Eppresso\Model\Fee;

/**
 * The fee that the client accepts for a create, renew, transfer or update (RFC 8748 §5.2):
 * <fee:currency> and <fee:fee>. The server refuses the command (2004) if the amount is lower
 * than its own or the currency is wrong. Registry rules on the currency belong to the registry
 * validators.
 */
readonly class FeeCharge
{
    /**
     * @param string      $amount   The fee as a decimal string of zero or more, e.g. "25.00".
     * @param string|null $currency ISO 4217 code; without it the server uses the account currency.
     * @throws \InvalidArgumentException If the amount is not a non-negative decimal or the currency
     *                                   is not three upper-case letters.
     */
    public function __construct(
        public string $amount,
        public ?string $currency = null,
    ) {
        if (!FeeAmount::isNonNegative($amount)) {
            throw new \InvalidArgumentException(
                sprintf('The fee must be a decimal of zero or more, "%s" given.', $amount),
            );
        }

        if ($currency !== null) {
            self::assertCurrency($currency);
        }
    }

    /**
     * @throws \InvalidArgumentException If $currency is not three upper-case letters (RFC 8748 §3.2).
     */
    public static function assertCurrency(string $currency): void
    {
        if (preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            throw new \InvalidArgumentException(sprintf(
                'The fee currency must be an ISO 4217 code of three upper-case letters, "%s" given.',
                $currency,
            ));
        }
    }
}
