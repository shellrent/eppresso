<?php

declare(strict_types=1);

namespace Eppresso\Enum;

/**
 * The level of a loginSec:event (RFC 8807 §3.1).
 */
enum LoginSecEventLevel: string
{
    /** Something to address before it becomes an error, e.g. a password expiring soon. */
    case Warning = 'warning';

    /** Something already wrong, e.g. an expired password still accepted for this login. */
    case Error = 'error';
}
