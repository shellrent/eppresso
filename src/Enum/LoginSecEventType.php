<?php

declare(strict_types=1);

namespace Eppresso\Enum;

/**
 * The type of a loginSec:event (RFC 8807 §3.1).
 */
enum LoginSecEventType: string
{
    /** The password (the API key for .it.com) is about to expire or has expired. */
    case Password = 'password';

    /** The client certificate is about to expire or has expired. */
    case Certificate = 'certificate';

    /** The TLS cipher is weak or will no longer be accepted. */
    case Cipher = 'cipher';

    /** The TLS protocol is weak or will no longer be accepted. */
    case TlsProtocol = 'tlsProtocol';

    /** The new password does not meet the server policy. */
    case NewPw = 'newPW';

    /** A security statistic, identified by the name attribute (e.g. failedLogins). */
    case Stat = 'stat';

    /** A server-specific event, identified by the name attribute. */
    case Custom = 'custom';
}
