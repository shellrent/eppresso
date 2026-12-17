<?php

declare(strict_types=1);

namespace Eppresso\Enum;

/**
 * Grace period statuses of the Registry Grace Period extension (RFC 3915, rgp:rgpStatus).
 */
enum RgpStatus: string
{
    case AddPeriod        = 'addPeriod';
    case AutoRenewPeriod  = 'autoRenewPeriod';
    case RenewPeriod      = 'renewPeriod';
    case TransferPeriod   = 'transferPeriod';
    case PendingDelete    = 'pendingDelete';
    case PendingRestore   = 'pendingRestore';
    case RedemptionPeriod = 'redemptionPeriod';
}
