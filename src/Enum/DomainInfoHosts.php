<?php

declare(strict_types=1);

namespace Eppresso\Enum;

/**
 * The hosts attribute of a domain info (RFC 5731 §3.1.2): which host information to return.
 */
enum DomainInfoHosts: string
{
    /** Delegated name servers and subordinate hosts (the default). */
    case All = 'all';

    /** Only the delegated name servers. */
    case Delegated = 'del';

    /** Only the subordinate hosts. */
    case Subordinate = 'sub';

    /** No host information. */
    case None = 'none';
}
