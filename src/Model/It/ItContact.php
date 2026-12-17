<?php

declare(strict_types=1);

namespace Eppresso\Model\It;

use Eppresso\Model\Contact;

/**
 * A Registro.it contact — composes the RFC Contact with .it-specific extension data.
 *
 * Returned by ItContactInfoResponse. Contains the base RFC contact data
 * plus the extcon:infData block parsed from the <extension> element.
 */
readonly class ItContact
{
    /**
     * @param Contact            $base               The RFC contact data (id, postalInfo, voice, etc.).
     * @param bool               $consentForPublishing Whether the contact consents to WHOIS publishing.
     * @param ItRegistrantData|null $registrant       Registrant-specific data; null for non-Registrant contacts.
     */
    public function __construct(
        public Contact $base,
        public bool $consentForPublishing,
        public ?ItRegistrantData $registrant,
    ) {
    }
}
