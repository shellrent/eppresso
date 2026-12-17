<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain\Dto\ItCom;

use Eppresso\Model\Fee\FeeCharge;
use Eppresso\Model\Rgp\RestoreReport;
use Eppresso\Validator\ItCom\ItComCommandValidator;

readonly class ItComDomainRestoreData
{
    /**
     * @param string             $name   The domain in redemptionPeriod.
     * @param FeeCharge|null     $fee    The accepted restore fee.
     * @param RestoreReport|null $report With a report, <rgp:restore op="report"> (RFC 3915 §4.2.5) instead
     *                                   of the request; the .it.com manual describes only the request (§18).
     * @throws \InvalidArgumentException If the fee currency is not USD.
     */
    public function __construct(
        public string $name,
        public ?FeeCharge $fee = null,
        public ?RestoreReport $report = null,
    ) {
        ItComCommandValidator::assertFeeCharge($this->fee);
    }
}
