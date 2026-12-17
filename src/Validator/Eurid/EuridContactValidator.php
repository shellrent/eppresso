<?php

declare(strict_types=1);

namespace Eppresso\Validator\Eurid;

use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Enum\Eurid\EuridContactType;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;

/**
 * Client-side checks of the EURid contact rules (Registration Guidelines Part 2, June 2026,
 * §5.2 and §5.4), so that a request fails with a clear message instead of a 2003, 2102, 2306
 * or 2308 result code.
 *
 * Rules that need registry data (accepted countries and languages, eligibility, the type of
 * the contact being updated) are left to the server.
 */
final class EuridContactValidator
{
    /** contact-ext:lang: two letters (contactLangType), see Annex B. */
    private const string LANG_PATTERN = '/^[a-zA-Z]{2}$/';

    /** contact-ext:vat: at most 20 characters (vatType). */
    public const int MAX_VAT_LENGTH = 20;

    /**
     * @throws \InvalidArgumentException If the contact breaks a §5.2 rule.
     */
    public static function assertCreate(
        ContactCreateData $contact,
        EuridContactType $type,
        bool $naturalPerson,
        string $lang,
        ?string $vat,
        ?string $whoisEmail,
        ?string $countryOfCitizenship,
    ): void {
        self::assertPostalInfo($contact->postalInfo);

        $postalInfo = $contact->postalInfo[array_key_first($contact->postalInfo)];
        if ($postalInfo->org === null && in_array($type, [EuridContactType::Billing, EuridContactType::Tech], true)) {
            self::fail(sprintf('org is required for a %s contact (2003)', $type->value));
        }

        if ($contact->voice === null) {
            self::fail('the phone number (voice) is required (2003)');
        }

        self::assertPhones($contact->voice, $contact->fax);

        if ($contact->disclose !== null) {
            self::fail('disclose is not supported (2102)');
        }

        self::assertLang($lang);
        self::assertVat($vat);

        if ($whoisEmail !== null && $type !== EuridContactType::Registrant) {
            self::fail('whoisEmail is only for registrant contacts (2308)');
        }

        if ($countryOfCitizenship !== null && ($type !== EuridContactType::Registrant || !$naturalPerson)) {
            self::fail('countryOfCitizenship is only for registrants who are natural persons (2308)');
        }
    }

    /**
     * @throws \InvalidArgumentException If the update breaks a §5.4 rule.
     */
    public static function assertUpdate(ContactUpdateData $contact, ?string $lang, ?string $vat): void
    {
        if ($contact->addStatuses !== [] || $contact->remStatuses !== []) {
            self::fail('contact statuses cannot be updated (2102)');
        }

        if ($contact->newPostalInfo !== null) {
            self::assertPostalInfo($contact->newPostalInfo);
        }

        self::assertPhones($contact->newVoice, $contact->newFax);

        if ($contact->newDisclose !== null) {
            self::fail('disclose is not supported (2102)');
        }

        if ($contact->newAuthInfo !== null) {
            self::fail('the contact authInfo is not used');
        }

        if ($lang !== null) {
            self::assertLang($lang);
        }

        self::assertVat($vat);
    }

    /**
     * Exactly one postalInfo of type "loc", with the postal code that EURid requires.
     *
     * @param array<PostalInfo> $postalInfo
     */
    private static function assertPostalInfo(array $postalInfo): void
    {
        if (count($postalInfo) !== 1) {
            self::fail('a contact has exactly one postalInfo (2308)');
        }

        $first = $postalInfo[array_key_first($postalInfo)];
        if ($first->type !== PostalInfoType::Loc) {
            self::fail('postalInfo must have type "loc" (2306)');
        }

        if ($first->addr->pc === null || $first->addr->pc === '') {
            self::fail('the postal code (pc) is required (2003)');
        }
    }

    private static function assertPhones(?Phone $voice, ?Phone $fax): void
    {
        if ($voice?->ext !== null || $fax?->ext !== null) {
            self::fail('phone and fax extensions (x) are not supported (2102)');
        }
    }

    private static function assertLang(string $lang): void
    {
        if (preg_match(self::LANG_PATTERN, $lang) !== 1) {
            self::fail(sprintf('the language "%s" must be a two-letter code', $lang));
        }
    }

    private static function assertVat(?string $vat): void
    {
        if ($vat !== null && mb_strlen($vat) > self::MAX_VAT_LENGTH) {
            self::fail(sprintf('the VAT number is longer than %d characters', self::MAX_VAT_LENGTH));
        }
    }

    private static function fail(string $reason): never
    {
        throw new \InvalidArgumentException('EURid contact: ' . $reason . '.');
    }
}
