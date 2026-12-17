<?php

declare(strict_types=1);

namespace Eppresso\Command\Contact\Dto\Eurid;

use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Validator\Eurid\EuridContactValidator;

/**
 * DTO for the EURid contact:update command (Registration Guidelines Part 2, June 2026, §5.4).
 *
 * Wraps the RFC ContactUpdateData with the optional contact-ext:chg fields; only the fields
 * that are set are sent, and the extension is always present (an empty chg otherwise). The
 * contact type cannot be changed (2102): create a new contact instead. Statuses, disclose, the
 * contact authInfo and phone extensions are not supported; a new postalInfo must be a single
 * "loc" block with a postal code.
 */
readonly class EuridContactUpdateData
{
    /**
     * @param ContactUpdateData $base                    RFC contact update fields.
     * @param bool|null         $newNaturalPerson        New naturalPerson value (null = no change).
     * @param string|null       $newLang                 New two-letter language code (null = no change).
     * @param string|null       $newVat                  New VAT number (null = no change).
     * @param string|null       $newWhoisEmail           New WHOIS email, registrant contacts only (null = no change).
     * @param string|null       $newCountryOfCitizenship New country of citizenship (null = no change).
     * @throws \InvalidArgumentException If the update breaks a rule of §5.4.
     */
    public function __construct(
        public ContactUpdateData $base,
        public ?bool $newNaturalPerson = null,
        public ?string $newLang = null,
        public ?string $newVat = null,
        public ?string $newWhoisEmail = null,
        public ?string $newCountryOfCitizenship = null,
    ) {
        $base->assertNoRemoval('EURid');
        EuridContactValidator::assertUpdate($base, $newLang, $newVat);
    }

    /**
     * Whether any contact-ext:chg field is set.
     */
    public function hasExtensionChanges(): bool
    {
        return $this->newNaturalPerson !== null
            || $this->newLang !== null
            || $this->newVat !== null
            || $this->newWhoisEmail !== null
            || $this->newCountryOfCitizenship !== null;
    }
}
