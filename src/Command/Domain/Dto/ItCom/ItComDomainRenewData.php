<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain\Dto\ItCom;

use Eppresso\Command\Domain\Dto\DomainRenewData;
use Eppresso\Model\Fee\FeeCharge;
use Eppresso\Validator\ItCom\ItComCommandValidator;

readonly class ItComDomainRenewData
{
    public function __construct(
        public DomainRenewData $base,
        public ?FeeCharge $fee = null,
    ) {
        ItComCommandValidator::assertPeriod($this->base->period);
        ItComCommandValidator::assertFeeCharge($this->fee);
    }
}
