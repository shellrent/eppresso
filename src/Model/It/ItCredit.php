<?php

declare(strict_types=1);

namespace Eppresso\Model\It;

/**
 * The credit of a Registro.it Registrar and when it was read, from the response to a login
 * (Technical Guidelines v4.0, §7.1.3) or from a credit message of the poll queue (§6.7.1).
 */
readonly class ItCredit
{
    /**
     * @param string             $amount The credit as sent, a decimal string (e.g. "48739.112"):
     *                                   use a decimal library, not floats, to compute with it.
     * @param \DateTimeImmutable $at     When the registry reported it.
     */
    public function __construct(
        public string $amount,
        public \DateTimeImmutable $at,
    ) {
    }
}
