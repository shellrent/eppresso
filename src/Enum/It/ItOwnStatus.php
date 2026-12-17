<?php

declare(strict_types=1);

namespace Eppresso\Enum\It;

/**
 * Registro.it own domain statuses (extdom:ownStatus, extdom-2.0.xsd).
 *
 * They complete the RFC domain:status and the rgp:rgpStatus values: for example the
 * Guidelines status "inactive/dnsHold" is domain:status "inactive" plus ownStatus "dnsHold"
 * (Technical Guidelines v4.0, §2.3.1 and §4.2.2).
 */
enum ItOwnStatus: string
{
    /** The periodic DNS check of the Registry failed: the domain is not delegated. */
    case DnsHold = 'dnsHold';

    /** The Registrar no longer has an active contract with the Registry. */
    case NoRegistrar = 'noRegistrar';

    /** An opposition procedure is active on the domain. */
    case Challenged = 'challenged';

    /** The domain was revoked by the Registry. */
    case Revoked = 'revoked';

    /** A reassignment or opposition procedure ended in favour of a third party. */
    case ToBeReassigned = 'toBeReassigned';

    /** The domain expired and was not renewed because the Registrar credit was insufficient. */
    case NotRenewed = 'notRenewed';

    /** A bulk transfer is in progress ("pendingTransfer/bulk"). */
    case Bulk = 'bulk';
}
