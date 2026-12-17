<?php

declare(strict_types=1);

namespace Eppresso\Enum;

enum DomainStatus: string
{
    case ClientDeleteProhibited   = 'clientDeleteProhibited';
    case ClientHold               = 'clientHold';
    case ClientRenewProhibited    = 'clientRenewProhibited';
    case ClientTransferProhibited = 'clientTransferProhibited';
    case ClientUpdateProhibited   = 'clientUpdateProhibited';
    case Inactive                 = 'inactive';
    case Ok                       = 'ok';
    case PendingCreate            = 'pendingCreate';
    case PendingDelete            = 'pendingDelete';
    case PendingRenew             = 'pendingRenew';
    case PendingTransfer          = 'pendingTransfer';
    case PendingUpdate            = 'pendingUpdate';
    case ServerDeleteProhibited   = 'serverDeleteProhibited';
    case ServerHold               = 'serverHold';
    case ServerRenewProhibited    = 'serverRenewProhibited';
    case ServerTransferProhibited = 'serverTransferProhibited';
    case ServerUpdateProhibited   = 'serverUpdateProhibited';
}
