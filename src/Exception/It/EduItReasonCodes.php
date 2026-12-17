<?php

declare(strict_types=1);

namespace Eppresso\Exception\It;

/**
 * Constants for Registro.it reasonCodes specific to edu.it operations.
 *
 * These codes appear in <extepp:reasonCode> inside error responses when
 * performing operations on edu.it domains or their Registrant contacts.
 *
 * Usage example:
 *   catch (ItReasonCodeException $e) {
 *       if ($e->reasonCode === EduItReasonCodes::ENTITY_TYPE_INCONSISTENT_WITH_SCHOOL_CODE) {
 *           // handle invalid entityType for edu.it
 *       }
 *   }
 */
final class EduItReasonCodes
{
    // Contact errors (8xxx) — edu.it specific

    /** EntityType is not consistent with schoolCode (EPP 2004). */
    public const int ENTITY_TYPE_INCONSISTENT_WITH_SCHOOL_CODE = 8100;

    /** schoolCode is not valid (EPP 2005). */
    public const int SCHOOL_CODE_NOT_VALID = 8101;

    /** schoolCode does not exist (EPP 2004). */
    public const int SCHOOL_CODE_NOT_FOUND = 8102;

    /** schoolCode is inactive (EPP 2004). */
    public const int SCHOOL_CODE_INACTIVE = 8103;

    /** regCode is not consistent with schoolCode (EPP 2004). */
    public const int REG_CODE_INCONSISTENT_WITH_SCHOOL_CODE = 8104;

    /** Unable to validate schoolCode (server-side error) (EPP 2400). */
    public const int SCHOOL_CODE_VALIDATION_ERROR = 8105;

    // Domain errors (9xxx) — edu.it specific

    /** Registrar not enabled to manage edu.it domains (EPP 2308). */
    public const int REGISTRAR_NOT_ENABLED_FOR_EDU_IT = 9100;

    /** Unable to check if edu.it domain is reserved (EPP 2400). */
    public const int EDU_IT_RESERVATION_CHECK_FAILED = 9101;

    /** Domain edu.it cannot be associated with a Registrant without schoolCode (EPP 2308). */
    public const int EDU_IT_REGISTRANT_MISSING_SCHOOL_CODE = 9102;

    /** Domain edu.it is reserved for a Registrant with a different schoolCode (EPP 2308). */
    public const int EDU_IT_RESERVED_FOR_DIFFERENT_SCHOOL = 9103;
}
