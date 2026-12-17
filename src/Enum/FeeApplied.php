<?php

declare(strict_types=1);

namespace Eppresso\Enum;

/**
 * When a fee is charged: the applied attribute of <fee:fee> (RFC 8748 §3.4).
 */
enum FeeApplied: string
{
    /** Charged when the command is processed. */
    case Immediate = 'immediate';

    /** Charged later, after an out-of-band process (e.g. a manual review). */
    case Delayed = 'delayed';
}
