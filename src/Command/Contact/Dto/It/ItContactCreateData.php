<?php

declare(strict_types=1);

namespace Eppresso\Command\Contact\Dto\It;

use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Model\It\ItRegistrantData;
use Eppresso\Validator\It\ItContactValidator;

/**
 * DTO for the .it-specific contact:create command (Technical Guidelines v4.0, §3.1.1).
 *
 * Since v4.0 every contact is a Registrant: the Registrant data is mandatory and admin and
 * tech contacts no longer exist. The constructor checks the rules of §3.1.1.1: one postalInfo
 * of type "loc", voice, sp and pc present, no fax, org equal to name (and mandatory unless the
 * Registrant is a natural person), and consentForPublishing true unless the entity type is 1 or 3.
 */
readonly class ItContactCreateData
{
    /**
     * @param ContactCreateData $base                 The RFC contact create data.
     * @param bool              $consentForPublishing Consent to the publication of personal data; must be
     *                                                true unless the entity type is 1 or 3.
     * @param ItRegistrantData  $registrant           Nationality, entity type, regCode and, for edu.it,
     *                                                schoolCode.
     * @throws \InvalidArgumentException If the contact breaks a rule of the Technical Guidelines v4.0.
     */
    public function __construct(
        public ContactCreateData $base,
        public bool $consentForPublishing,
        public ItRegistrantData $registrant,
    ) {
        ItContactValidator::assertCreate($base, $consentForPublishing, $registrant);
    }
}
