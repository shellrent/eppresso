<?php

declare(strict_types=1);

namespace Eppresso\Enum\Launch;

/**
 * The launch phases of RFC 8334 §2.3.
 */
enum LaunchPhaseName: string
{
    /** Registrations or applications of trademark holders, with a signed mark (SMD). */
    case Sunrise = 'sunrise';

    /** Applications before general availability, often resolved by auction. */
    case Landrush = 'landrush';

    /** Trademark Claims: the registrant accepts a claims notice for names matching a mark. */
    case Claims = 'claims';

    /** General availability. */
    case Open = 'open';

    /** A server-specific phase, named by the name attribute. */
    case Custom = 'custom';
}
