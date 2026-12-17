<?php

declare(strict_types=1);

namespace Eppresso\Model\It;

use Eppresso\Enum\It\EntityType;

/**
 * Registrant-specific data required by the Registro.it extcon extension.
 *
 * This data is mandatory for all Registrant contacts in .it and is sent
 * inside the <extcon:registrant> block of extcon:create / extcon:infData.
 */
readonly class ItRegistrantData
{
    /**
     * @param string      $nationalityCode ISO 3166-1 2-letter country code (e.g. 'IT', 'FR').
     * @param EntityType  $entityType      Legal nature of the Registrant (1–7).
     * @param string      $regCode         Tax code, VAT number, or document number.
     * @param string|null $schoolCode      Mechanographic code — required for edu.it Registrants only.
     */
    public function __construct(
        public string $nationalityCode,
        public EntityType $entityType,
        public string $regCode,
        public ?string $schoolCode = null,
    ) {
    }
}
