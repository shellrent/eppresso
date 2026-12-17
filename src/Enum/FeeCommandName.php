<?php

declare(strict_types=1);

namespace Eppresso\Enum;

/**
 * The name attribute of <fee:command> (RFC 8748 §3.1).
 */
enum FeeCommandName: string
{
    case Create = 'create';
    case Delete = 'delete';
    case Renew = 'renew';
    case Update = 'update';
    case Transfer = 'transfer';
    /** RGP restore (RFC 3915). */
    case Restore = 'restore';
    /** A server-specific command, named by customName. */
    case Custom = 'custom';
}
