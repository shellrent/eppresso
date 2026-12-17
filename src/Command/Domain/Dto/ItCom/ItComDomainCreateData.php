<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain\Dto\ItCom;

use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Model\Fee\FeeCharge;
use Eppresso\Model\Launch\LaunchCreate;
use Eppresso\Model\SecDns\SecDnsData;
use Eppresso\Validator\ItCom\ItComCommandValidator;

readonly class ItComDomainCreateData
{
    /**
     * @param DomainCreateData  $base   The domain.
     * @param SecDnsData|null   $secDns DS records or keys.
     * @param FeeCharge|null    $fee    The accepted fee; required for premium domains (§15).
     * @param LaunchCreate|null $launch Sunrise or claims create, required outside the Open phase (§25).
     * @throws \InvalidArgumentException If a rule of the manual v1.9 is broken.
     */
    public function __construct(
        public DomainCreateData $base,
        public ?SecDnsData $secDns = null,
        public ?FeeCharge $fee = null,
        public ?LaunchCreate $launch = null,
    ) {
        $this->base->requireRegistrant();
        ItComCommandValidator::assertPeriod($this->base->period);
        ItComCommandValidator::assertCreateNameservers($this->base->nameservers);
        ItComCommandValidator::assertFeeCharge($this->fee);
        if ($this->launch !== null) {
            ItComCommandValidator::assertLaunchCreate($this->launch, $this->base->nameservers);
        }
    }
}
