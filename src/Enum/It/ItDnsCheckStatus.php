<?php

declare(strict_types=1);

namespace Eppresso\Enum\It;

/**
 * Outcome of a Registro.it DNS check, of one of its tests or of a name server
 * (extdom:DnsValidatorStatus).
 */
enum ItDnsCheckStatus: string
{
    case Succeeded = 'SUCCEEDED';
    case Warning   = 'WARNING';
    case Failed    = 'FAILED';
}
