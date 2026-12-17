<?php

declare(strict_types=1);

namespace Eppresso\Model\Fee;

use Eppresso\Enum\FeeCommandName;
use Eppresso\Model\Period;

/**
 * One <fee:command> of a fee check (RFC 8748 §5.1.1): the command to price, with at most one
 * period. For several periods of the same command, send several FeeCheckCommand.
 */
readonly class FeeCheckCommand
{
    /**
     * @param FeeCommandName $name       The command to price.
     * @param Period|null    $period     The period; without it the server uses its default one.
     * @param string|null    $customName The server-specific command, required with FeeCommandName::Custom.
     * @param string|null    $phase      Launch phase (RFC 8334), e.g. "sunrise".
     * @param string|null    $subphase   Custom phase or subphase; requires $phase.
     * @throws \InvalidArgumentException If customName does not go with Custom, or subphase lacks a phase.
     */
    public function __construct(
        public FeeCommandName $name,
        public ?Period $period = null,
        public ?string $customName = null,
        public ?string $phase = null,
        public ?string $subphase = null,
    ) {
        if (($name === FeeCommandName::Custom) !== ($customName !== null)) {
            throw new \InvalidArgumentException(
                'A fee command named "custom" needs a customName, and only it can have one (RFC 8748 §3.1).',
            );
        }

        if ($subphase !== null && $phase === null) {
            throw new \InvalidArgumentException('A fee subphase needs a phase (2003, RFC 8748 §3.8).');
        }

        foreach (['customName' => $customName, 'phase' => $phase, 'subphase' => $subphase] as $field => $value) {
            if ($value !== null && trim($value) === '') {
                throw new \InvalidArgumentException(sprintf('The fee %s must not be blank.', $field));
            }
        }
    }
}
