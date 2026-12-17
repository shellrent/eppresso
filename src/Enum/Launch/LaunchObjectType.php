<?php

declare(strict_types=1);

namespace Eppresso\Enum\Launch;

/**
 * What a launch create makes (RFC 8334 §3.3).
 */
enum LaunchObjectType: string
{
    /** An application, allocated later (e.g. after validation or an auction). */
    case Application = 'application';

    /** A registration, created at once. */
    case Registration = 'registration';
}
