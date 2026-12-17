<?php

declare(strict_types=1);

namespace Eppresso\Validator\It;

use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\It\ItRegistrantData;

/**
 * Client-side checks of the Registro.it contact rules (Technical Guidelines v4.0, §3.1.1.1,
 * §3.1.1.2 and §3.2.1.1), so that a request fails with a clear message instead of a reason code.
 *
 * Only the rules that do not need registry data are checked: tax code formats, Italian
 * provinces and country lists are left to the server.
 */
final class ItContactValidator
{
    /** Contact ID: 1-16 letters, digits and hyphens (§3.1.1.1). */
    private const string ID_PATTERN = '/^[a-zA-Z0-9-]{1,16}$/';

    /**
     * @throws \InvalidArgumentException If the contact breaks a v4.0 rule.
     */
    public static function assertCreate(
        ContactCreateData $contact,
        bool $consentForPublishing,
        ItRegistrantData $registrant,
    ): void {
        if (preg_match(self::ID_PATTERN, $contact->id) !== 1) {
            self::fail(sprintf('the contact ID "%s" must be 1-16 letters, digits or hyphens', $contact->id));
        }

        // §3.1.1.2: the "DUP" prefix marks duplicated contacts.
        if (str_starts_with($contact->id, 'DUP')) {
            self::fail(sprintf('the contact ID "%s" must not start with "DUP"', $contact->id));
        }

        if (count($contact->postalInfo) !== 1) {
            self::fail('a contact has exactly one postalInfo');
        }

        $postalInfo = $contact->postalInfo[array_key_first($contact->postalInfo)];
        if ($postalInfo->type !== PostalInfoType::Loc) {
            self::fail('postalInfo must have type "loc"');
        }

        if ($postalInfo->addr->sp === null || $postalInfo->addr->pc === null) {
            self::fail('the address requires the province (sp) and the postal code (pc)');
        }

        if ($contact->voice === null) {
            self::fail('the phone number (voice) is required');
        }

        if ($contact->fax !== null) {
            self::fail('the fax number is not supported (reason code 8071)');
        }

        $entityType = $registrant->entityType;
        if ($postalInfo->org !== null && $postalInfo->org !== $postalInfo->name) {
            self::fail('org must be equal to name');
        }

        if (!$entityType->isNaturalPerson()) {
            if ($postalInfo->org === null) {
                self::fail(sprintf('org is required for entity type %d and must be equal to name', $entityType->value));
            }

            if (strtoupper($postalInfo->addr->cc) !== strtoupper($registrant->nationalityCode)) {
                self::fail(sprintf(
                    'the country (cc) must be equal to the nationality for entity type %d',
                    $entityType->value,
                ));
            }
        }

        if ($entityType->requiresConsentForPublishing() && !$consentForPublishing) {
            self::fail(sprintf('consentForPublishing must be true for entity type %d', $entityType->value));
        }

        // A Registrant with a schoolCode is an edu.it Registrant (edu.it addendum §2).
        EduItValidator::assertRegistrant($registrant);
    }

    /**
     * @throws \InvalidArgumentException If the update changes data that v4.0 does not allow to change.
     */
    public static function assertUpdate(ContactUpdateData $contact): void
    {
        if ($contact->newPostalInfo !== null) {
            self::fail('name and org cannot be changed; pass the new address as newAddress');
        }

        if ($contact->newFax !== null) {
            self::fail('the fax number is not supported (reason code 8071)');
        }
    }

    /**
     * @throws \InvalidArgumentException
     */
    private static function fail(string $reason): never
    {
        throw new \InvalidArgumentException('Registro.it contact: ' . $reason . '.');
    }
}
