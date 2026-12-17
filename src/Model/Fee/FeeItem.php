<?php

declare(strict_types=1);

namespace Eppresso\Model\Fee;

use Eppresso\Enum\FeeApplied;

/**
 * A <fee:fee> (zero or more) or a <fee:credit> (negative) of a response (RFC 8748 §3.4). The
 * net amount of a command is the sum of its fees and credits.
 */
readonly class FeeItem
{
    /**
     * @param string          $amount      Decimal string as sent, e.g. "10.00" or "-5.00".
     * @param string|null     $description Free text, e.g. "Registration Fee".
     * @param string          $lang        Language of the description.
     * @param bool|null       $refundable  Whether the fee is refunded if the object is deleted; null
     *                                     when the server does not say (fees only).
     * @param string|null     $gracePeriod Period in which the fee is refundable, as an XML Schema
     *                                     duration (e.g. "P5D"; fees only).
     * @param FeeApplied|null $applied     When the fee is charged (fees only).
     */
    public function __construct(
        public string $amount,
        public ?string $description = null,
        public string $lang = 'en',
        public ?bool $refundable = null,
        public ?string $gracePeriod = null,
        public ?FeeApplied $applied = null,
    ) {
    }
}
