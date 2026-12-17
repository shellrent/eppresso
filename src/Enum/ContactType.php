<?php

declare(strict_types=1);

namespace Eppresso\Enum;

/**
 * The type of a <domain:contact> (RFC 5731 §2.4): admin, billing or tech. The registrant has its
 * own element, <domain:registrant>.
 */
enum ContactType: string
{
    case Admin      = 'admin';
    case Tech       = 'tech';
    case Billing    = 'billing';
}
