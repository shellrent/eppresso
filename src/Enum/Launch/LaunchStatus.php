<?php

declare(strict_types=1);

namespace Eppresso\Enum\Launch;

/**
 * The status of a launch application (RFC 8334 §2.4).
 */
enum LaunchStatus: string
{
    case PendingValidation = 'pendingValidation';
    case Validated = 'validated';
    case Invalid = 'invalid';
    case PendingAllocation = 'pendingAllocation';
    case Allocated = 'allocated';
    case Rejected = 'rejected';
    /** A server-specific status, named by the name attribute. */
    case Custom = 'custom';
}
