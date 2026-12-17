<?php

declare(strict_types=1);

namespace Eppresso\Enum;

enum TransferStatus: string
{
    case Pending          = 'pending';
    case ClientApproved   = 'clientApproved';
    case ClientRejected   = 'clientRejected';
    case ClientCancelled  = 'clientCancelled';
    case ServerApproved   = 'serverApproved';
    case ServerCancelled  = 'serverCancelled';
}
