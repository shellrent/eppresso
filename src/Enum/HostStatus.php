<?php

declare(strict_types=1);

namespace Eppresso\Enum;

enum HostStatus: string
{
    case ClientDeleteProhibited = 'clientDeleteProhibited';
    case ClientUpdateProhibited = 'clientUpdateProhibited';
    case Linked = 'linked';
    case Ok = 'ok';
    case PendingCreate = 'pendingCreate';
    case PendingDelete = 'pendingDelete';
    case PendingTransfer = 'pendingTransfer';
    case PendingUpdate = 'pendingUpdate';
    case ServerDeleteProhibited = 'serverDeleteProhibited';
    case ServerUpdateProhibited = 'serverUpdateProhibited';
}
