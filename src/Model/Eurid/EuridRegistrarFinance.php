<?php

declare(strict_types=1);

namespace Eppresso\Model\Eurid;

/**
 * The finance data of the Registrar account (registrarFinance-1.0, Registration Guidelines
 * Part 2, June 2026, §10.2). Amounts are decimal strings, in euro, to avoid rounding.
 */
readonly class EuridRegistrarFinance
{
    /**
     * @param string      $paymentMode     PRE_PAYMENT or POST_PAYMENT.
     * @param string      $accountBalance  Balance of the account.
     * @param string|null $availableAmount Amount still available (pre-payment).
     * @param string|null $overdueAmount   Overdue amount (post-payment).
     * @param string|null $dueAmount       Due amount (post-payment).
     */
    public function __construct(
        public string $paymentMode,
        public string $accountBalance,
        public ?string $availableAmount = null,
        public ?string $overdueAmount = null,
        public ?string $dueAmount = null,
    ) {
    }

    public function isPrePayment(): bool
    {
        return $this->paymentMode === 'PRE_PAYMENT';
    }
}
