<?php

declare(strict_types=1);

namespace Eppresso\Enum;

enum ContactStatus: string
{
    case ClientDeleteProhibited = 'clientDeleteProhibited';
    case ClientTransferProhibited = 'clientTransferProhibited';
    case ClientUpdateProhibited = 'clientUpdateProhibited';
    case Linked = 'linked';
    case Ok = 'ok';
    case PendingCreate = 'pendingCreate';
    case PendingDelete = 'pendingDelete';
    case PendingTransfer = 'pendingTransfer';
    case PendingUpdate = 'pendingUpdate';
    case ServerDeleteProhibited = 'serverDeleteProhibited';
    case ServerTransferProhibited = 'serverTransferProhibited';
    case ServerUpdateProhibited = 'serverUpdateProhibited';
}
