<?php

declare(strict_types=1);

namespace Eppresso\Enum\Eurid;

/**
 * EURid contact type values for the contact-ext:type element.
 *
 * EURid requires every contact to declare an explicit type.
 * A contact can only be used in the role it was created for.
 */
enum EuridContactType: string
{
    /** Receives invoices; exactly 1 per registrar, required on every domain. */
    case Billing    = 'billing';

    /** Technical support; up to 10 active per registrar, up to 9 per domain. */
    case Tech       = 'tech';

    /** Domain name holder; exactly 1 per domain. */
    case Registrant = 'registrant';

    /** Intermediate party (e.g. website builder); up to 5 per domain. */
    case Onsite     = 'onsite';

    /** Delegate of registrar; up to 1 per domain. */
    case Reseller   = 'reseller';
}
