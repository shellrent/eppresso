<?php

declare(strict_types=1);

namespace Eppresso\Enum;

enum TransferOp: string
{
    case Request = 'request';
    case Approve = 'approve';
    case Reject  = 'reject';
    case Cancel  = 'cancel';
    case Query   = 'query';
}
