<?php

declare(strict_types=1);

namespace Eppresso\Enum\Eurid;

/**
 * What an EURid domain:delete does (Registration Guidelines Part 2, June 2026, Table 71 and
 * §6.8.5), chosen with the named constructors of EuridDomainDeleteData.
 */
enum EuridDomainDeleteMode
{
    /** domain-ext:schedule: quarantine at the first deletion job after the date (1001). */
    case Scheduled;

    /** domain-ext:cancel: clears the scheduled deletion date. */
    case CancelScheduled;

    /** No extension: the domain is deleted at once (1000). */
    case Immediate;
}
