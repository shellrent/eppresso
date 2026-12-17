<?php

declare(strict_types=1);

namespace Eppresso\Command\Contact\Dto\It;

use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Model\Address;
use Eppresso\Validator\It\ItContactValidator;

/**
 * DTO for the .it-specific contact:update command (Technical Guidelines v4.0, §3.2.1).
 *
 * Registro.it allows changing the address, voice, email, statuses and consentForPublishing.
 * Name, org and the Registrant data (nationality, entity type, regCode) cannot be changed,
 * and fax is not supported: the address is therefore passed as $newAddress, and
 * $base->newPostalInfo and $base->newFax are rejected.
 */
readonly class ItContactUpdateData
{
    /**
     * @param ContactUpdateData $base                    The RFC contact update data, without newPostalInfo
     *                                                   and newFax.
     * @param bool|null         $newConsentForPublishing New consent value; null = no change.
     * @param Address|null      $newAddress              New address, sent in a postalInfo of type "loc"
     *                                                   without name and org; null = no change.
     * @throws \InvalidArgumentException If the update changes data that Registro.it does not allow to change.
     */
    public function __construct(
        public ContactUpdateData $base,
        public ?bool $newConsentForPublishing = null,
        public ?Address $newAddress = null,
    ) {
        $base->assertNoRemoval('Registro.it');
        ItContactValidator::assertUpdate($base);
    }
}
