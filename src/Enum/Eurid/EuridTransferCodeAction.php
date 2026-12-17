<?php

declare(strict_types=1);

namespace Eppresso\Enum\Eurid;

/**
 * What an EURid domain:info does with the transfer authorisation code (authInfo-1.1,
 * Registration Guidelines Part 2, June 2026, §6.4.2, Table 46). Only for the domains of the
 * Registrar's own portfolio.
 */
enum EuridTransferCodeAction
{
    /** authInfo:request: generates a code, valid for 40 days (2302 if one exists). */
    case Request;

    /** authInfo:cancel: cancels the code. */
    case Cancel;
}
