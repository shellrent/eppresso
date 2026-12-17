<?php

declare(strict_types=1);

namespace Eppresso\Enum\It;

/**
 * Registro.it Registrant entity types (extcon:entityType).
 *
 * Defines the legal nature of the Registrant contact; values 1–7 as specified in the
 * Registro.it Technical Guidelines v4.0, §3.1.1.1.
 */
enum EntityType: int
{
    /** Italian and foreign natural persons. */
    case ItalianAndForeignNaturalPerson = 1;

    /** Companies or one-member companies. */
    case CompanyOrOneMemberCompany = 2;

    /** Sole proprietorships, freelancers and professionals, professional associations. */
    case FreelanceProfessional = 3;

    /** Non-profit organizations. */
    case NonProfitOrganization = 4;

    /** Public organizations. */
    case PublicOrganization = 5;

    /** Other subjects. */
    case OtherSubjects = 6;

    /** Foreign subjects equivalent to types 2–6, natural persons excluded. */
    case ForeignNonNaturalPerson = 7;

    /**
     * True only for natural persons (type 1): org is optional and the country may differ from
     * the nationality.
     */
    public function isNaturalPerson(): bool
    {
        return $this === self::ItalianAndForeignNaturalPerson;
    }

    /**
     * True when consentForPublishing must be true: every type except natural persons (1) and
     * sole proprietorships and freelancers (3).
     */
    public function requiresConsentForPublishing(): bool
    {
        return $this !== self::ItalianAndForeignNaturalPerson && $this !== self::FreelanceProfessional;
    }

    /**
     * Returns true if this entity type is valid for edu.it Registrant contacts.
     *
     * Only types 2 (company), 4 (non-profit), and 5 (public organization)
     * are accepted for edu.it domains per the edu.it guidelines.
     */
    public function isValidForEduIt(): bool
    {
        return match ($this) {
            self::CompanyOrOneMemberCompany,
            self::NonProfitOrganization,
            self::PublicOrganization => true,
            default                  => false,
        };
    }
}
