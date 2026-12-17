<?php

declare(strict_types=1);

namespace Eppresso\Enum\Eurid;

/**
 * The object types of the EURid poll messages (poll-1.2, Registration Guidelines Part 2,
 * June 2026, §9.5, Table 120).
 */
enum EuridPollObjectType: string
{
    case Contact         = 'CONTACT';
    case Domain          = 'DOMAIN';
    case Payment         = 'PAYMENT';
    case Keygroup        = 'KEYGROUP';
    case NameServerGroup = 'NAMESERVERGROUP';
    case Watermark       = 'WATERMARK';
}
