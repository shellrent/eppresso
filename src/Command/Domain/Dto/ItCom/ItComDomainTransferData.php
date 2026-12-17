<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain\Dto\ItCom;

use Eppresso\Command\Domain\Dto\DomainTransferData;
use Eppresso\Model\Fee\FeeCharge;
use Eppresso\Validator\ItCom\ItComCommandValidator;

readonly class ItComDomainTransferData
{
    public function __construct(
        public DomainTransferData $base,
        public ?FeeCharge $fee = null,
    ) {
        if ($this->base->period !== null) {
            ItComCommandValidator::assertPeriod($this->base->period);
        }
        ItComCommandValidator::assertFeeCharge($this->fee);
    }
}
