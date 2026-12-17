<?php

declare(strict_types=1);

namespace Eppresso\Enum\It;

/**
 * The operation of a Registro.it domain update. One update carries only one of them
 * (Technical Guidelines v4.0, §3.2.2.1, reason code 9041); name servers and DS records are the
 * same operation, and a new authInfo can be added to any of them.
 */
enum ItDomainUpdateOperation: string
{
    case Nameservers = 'nameservers';
    case DsRecords   = 'dsRecords';
    case Statuses    = 'statuses';
    case Registrant  = 'registrant';
    case AuthInfo    = 'authInfo';
    case Restore     = 'restore';
}
