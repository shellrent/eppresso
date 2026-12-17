<?php

declare(strict_types=1);

namespace Eppresso\Command\Contact\Dto\Eurid;

use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Enum\Eurid\EuridContactType;
use Eppresso\Validator\Eurid\EuridContactValidator;

/**
 * DTO for the EURid contact:create command (Registration Guidelines Part 2, June 2026, §5.2).
 *
 * Wraps the RFC ContactCreateData with the contact-ext:create fields: type, naturalPerson and
 * lang are required for every EURid contact. The base data needs exactly one postalInfo of
 * type "loc" with a postal code, a voice number without extension, no disclose, and an org for
 * billing and tech contacts. EURid assigns the contact ID and ignores the one sent.
 */
readonly class EuridContactCreateData
{
    /**
     * @param ContactCreateData $base                 RFC contact create fields.
     * @param EuridContactType  $type                 Contact role (billing|tech|registrant|onsite|reseller);
     *                                                a contact can only be used in this role.
     * @param bool              $naturalPerson        True if contact is a natural person.
     * @param string            $lang                 Two-letter language code (Annex B): the language of the
     *                                                registration agreement and of ADR proceedings.
     * @param string|null       $vat                  Optional VAT number with its country code (at most 20).
     * @param string|null       $whoisEmail           Optional WHOIS email address, registrant contacts only.
     * @param string|null       $countryOfCitizenship EU/EEA country code (Annex E), registrants who are natural
     *                                                persons only; required when they reside outside the EU/EEA.
     * @throws \InvalidArgumentException If the contact breaks a rule of §5.2.
     */
    public function __construct(
        public ContactCreateData $base,
        public EuridContactType $type,
        public bool $naturalPerson,
        public string $lang,
        public ?string $vat = null,
        public ?string $whoisEmail = null,
        public ?string $countryOfCitizenship = null,
    ) {
        EuridContactValidator::assertCreate(
            $base,
            $type,
            $naturalPerson,
            $lang,
            $vat,
            $whoisEmail,
            $countryOfCitizenship,
        );
    }
}
