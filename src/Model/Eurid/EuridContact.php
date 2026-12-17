<?php

declare(strict_types=1);

namespace Eppresso\Model\Eurid;

use Eppresso\Enum\Eurid\EuridContactType;
use Eppresso\Model\Contact;

/**
 * EURid contact: RFC contact data composed with EURid-specific extension fields.
 *
 * Parsed from a contact:info response that includes a contact-ext:infData block.
 */
readonly class EuridContact
{
    /**
     * @param Contact          $base                 RFC contact data.
     * @param EuridContactType $type                 Contact role in EURid system.
     * @param bool             $naturalPerson        True if contact is a natural person.
     * @param string           $lang                 ISO language code for ADR proceedings.
     * @param string|null      $vat                  VAT number (optional).
     * @param string|null      $whoisEmail           Alternate email for WHOIS display (registrant only).
     * @param string|null      $countryOfCitizenship EU/EEA country code (required for natural
     *                                              person registrant outside EEA).
     * @param bool|null        $hasReservedDomain      Registrants only: a linked domain is on the reserved
     *                                                 list (null for other contact types).
     * @param bool|null        $hasDomainOnHold        Registrants only: a linked domain is on hold.
     * @param bool|null        $hasDomainRegistryLock  Registrants only: a linked domain has a registry lock,
     *                                                 even if temporarily unlocked.
     * @param bool|null        $hasDomainRegistrarLock Registrants only: a linked domain has a registrar lock,
     *                                                 even if temporarily unlocked.
     */
    public function __construct(
        public Contact $base,
        public EuridContactType $type,
        public bool $naturalPerson,
        public string $lang,
        public ?string $vat = null,
        public ?string $whoisEmail = null,
        public ?string $countryOfCitizenship = null,
        public ?bool $hasReservedDomain = null,
        public ?bool $hasDomainOnHold = null,
        public ?bool $hasDomainRegistryLock = null,
        public ?bool $hasDomainRegistrarLock = null,
    ) {
    }
}
