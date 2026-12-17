<?php

declare(strict_types=1);

namespace Eppresso\Enum\Launch;

/**
 * The form of a launch check (RFC 8334 §3.1).
 */
enum LaunchCheckType: string
{
    /** Whether a trademark claims notice is needed for each name. */
    case Claims = 'claims';

    /** Availability of each name in the given phase (the response is the usual domain:chkData). */
    case Avail = 'avail';

    /** Whether a trademark exists for each name, in any phase. */
    case Trademark = 'trademark';
}
