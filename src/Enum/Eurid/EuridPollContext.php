<?php

declare(strict_types=1);

namespace Eppresso\Enum\Eurid;

/**
 * The contexts of the EURid poll messages (poll-1.2, Registration Guidelines Part 2, June 2026,
 * §9.7.1, Tables 126-139). Within a context, the code identifies the event.
 */
enum EuridPollContext: string
{
    /** 2700 CLONE: the domain was cloned. */
    case CloneDomain = 'CLONE_DOMAIN';

    /** 1700 QUARANTINED, 1710 DELEGATION_DELAYED, 1711 DELEGATION_SCHEDULED, 1720 RELEASED_FROM_QUARANTINE. */
    case Domain = 'DOMAIN';

    /** 2500 ACTIVATION: a homoglyph domain was activated. */
    case HomoglyphActivation = 'HOMOGLYPH_ACTIVATION';

    /** 2100-2112: transfers, on hold, withdrawal, suspension and reinstatement after a legal action. */
    case Legal = 'LEGAL';

    /** 2800-2802 DELETED: a contact, key group or name server group was deleted. */
    case ObjectCleanup = 'OBJECT_CLEANUP';

    /** 2400 INCOMING, 2401 AWAY: bulk transfer. */
    case Portfolio = 'PORTFOLIO';

    /** 2620 REACHED: registration limit watermark. */
    case RegistrationLimit = 'REGISTRATION_LIMIT';

    /** 2200-2203: registry lock enabled, removed, disabled, re-enabled. */
    case RegistryLock = 'REGISTRY_LOCK';

    /** 2200-2203: registrar lock enabled, removed, disabled, re-enabled. */
    case RegistrarLock = 'REGISTRAR_LOCK';

    /** 2000-2005: activation of reserved domain names. */
    case ReservedActivation = 'RESERVED_ACTIVATION';

    /** 0 DONE_TEST: test notification. */
    case Test = 'TEST';

    /** 2300-2312: transfers approved, rejected, away, within the portfolio, expired, cancelled. */
    case Transfer = 'TRANSFER';

    /** 2600 REACHED: balance watermark; 2610 REJECTED: direct debit rejected. */
    case Watermark = 'WATERMARK';

    /** 2113 SCHEDULED_FOR_SUSPENSION, 2114 SCHEDULED_FOR_SUSPENSION_CLEARED. */
    case RegistrantValidation = 'REGISTRANT_VALIDATION';
}
