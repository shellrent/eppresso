<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain\Dto\ItCom;

use Eppresso\Model\Fee\FeeCheckCommand;
use Eppresso\Model\Launch\LaunchCheck;
use Eppresso\Validator\ItCom\ItComCommandValidator;

readonly class ItComDomainCheckData
{
    /**
     * @param array<string>         $names       Domain names, at most 100 (§5).
     * @param list<FeeCheckCommand> $feeCommands Commands to price: create, renew, transfer or restore,
     *                                           one period each (several commands for several periods).
     * @param string|null           $feeCurrency Optional currency of the fee check: only USD.
     * @param LaunchCheck|null      $launch      Claims or availability check of a launch phase (§25); a
     *                                           claims check returns launch data instead of availability.
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public array $names,
        public array $feeCommands = [],
        public ?string $feeCurrency = null,
        public ?LaunchCheck $launch = null,
    ) {
        if ($this->names === []) {
            throw new \InvalidArgumentException('Domain check requires at least one domain name.');
        }

        foreach ($this->feeCommands as $feeCommand) {
            ItComCommandValidator::assertFeeCheckCommand($feeCommand);
        }
        ItComCommandValidator::assertCurrency($feeCurrency);
    }
}
