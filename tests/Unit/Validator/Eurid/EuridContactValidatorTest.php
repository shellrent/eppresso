<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Validator\Eurid;

use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactCreateData;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactUpdateData;
use Eppresso\Enum\ContactStatus;
use Eppresso\Enum\Eurid\EuridContactType;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Model\Disclose;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * EURid contact rules, Registration Guidelines Part 2 (June 2026), §5.2 and §5.4.
 */
final class EuridContactValidatorTest extends TestCase
{
    private static function postalInfo(
        PostalInfoType $type = PostalInfoType::Loc,
        ?string $org = null,
        ?string $pc = '1000',
    ): PostalInfo {
        return new PostalInfo($type, 'Ann Smith', $org, new Address(['Main Street 1'], 'Brussels', null, $pc, 'BE'));
    }

    /**
     * @param list<PostalInfo>|null $postalInfo
     */
    private static function base(
        ?array $postalInfo = null,
        ?Phone $voice = new Phone('+32.21234567'),
        ?Phone $fax = null,
        ?Disclose $disclose = null,
    ): ContactCreateData {
        return new ContactCreateData(
            id:         'c1',
            postalInfo: $postalInfo ?? [self::postalInfo()],
            email:      'ann@example.eu',
            voice:      $voice,
            fax:        $fax,
            disclose:   $disclose,
        );
    }

    private static function create(
        ?ContactCreateData $base = null,
        EuridContactType $type = EuridContactType::Registrant,
        bool $naturalPerson = true,
        string $lang = 'en',
        ?string $vat = null,
        ?string $whoisEmail = null,
        ?string $countryOfCitizenship = null,
    ): EuridContactCreateData {
        return new EuridContactCreateData(
            $base ?? self::base(),
            $type,
            $naturalPerson,
            $lang,
            $vat,
            $whoisEmail,
            $countryOfCitizenship,
        );
    }

    public function testValidContactsAreAccepted(): void
    {
        self::create(whoisEmail: 'whois@example.eu', countryOfCitizenship: 'IT', vat: 'BE0123456789');
        self::create(self::base([self::postalInfo(org: 'Example nv')]), EuridContactType::Tech, false, 'nl');
        self::create(self::base([self::postalInfo(org: 'Example nv')]), EuridContactType::Billing, false, 'fr');
        self::create(type: EuridContactType::Onsite);
        self::create(type: EuridContactType::Reseller, naturalPerson: false);
        self::create(self::base(fax: new Phone('+32.21234568')));

        $this->expectNotToPerformAssertions();
    }

    /**
     * @return iterable<string, array{\Closure(): mixed, string}>
     */
    public static function invalidCreates(): iterable
    {
        yield 'two postalInfo' => [
            static fn () => self::create(self::base([self::postalInfo(), self::postalInfo()])),
            'exactly one postalInfo',
        ];
        yield 'postalInfo int' => [
            static fn () => self::create(self::base([self::postalInfo(PostalInfoType::Int)])),
            'type "loc" (2306)',
        ];
        yield 'no postal code' => [
            static fn () => self::create(self::base([self::postalInfo(pc: null)])),
            'postal code (pc) is required',
        ];
        yield 'no voice' => [static fn () => self::create(self::base(voice: null)), 'voice) is required'];
        yield 'voice extension' => [
            static fn () => self::create(self::base(voice: new Phone('+32.21234567', '12'))),
            'extensions (x) are not supported',
        ];
        yield 'fax extension' => [
            static fn () => self::create(self::base(fax: new Phone('+32.21234567', '12'))),
            'extensions (x) are not supported',
        ];
        yield 'disclose' => [
            static fn () => self::create(self::base(disclose: new Disclose(false, email: true))),
            'disclose is not supported',
        ];
        yield 'tech without org' => [
            static fn () => self::create(type: EuridContactType::Tech, naturalPerson: false),
            'org is required for a tech contact',
        ];
        yield 'billing without org' => [
            static fn () => self::create(type: EuridContactType::Billing, naturalPerson: false),
            'org is required for a billing contact',
        ];
        yield 'language of three letters' => [static fn () => self::create(lang: 'eng'), 'two-letter code'];
        yield 'VAT longer than 20' => [
            static fn () => self::create(vat: str_repeat('1', 21)),
            'longer than 20 characters',
        ];
        yield 'whoisEmail of an on-site contact' => [
            static fn () => self::create(type: EuridContactType::Onsite, whoisEmail: 'whois@example.eu'),
            'whoisEmail is only for registrant contacts',
        ];
        yield 'citizenship of an organisation' => [
            static fn () => self::create(naturalPerson: false, countryOfCitizenship: 'IT'),
            'countryOfCitizenship is only for registrants who are natural persons',
        ];
        yield 'citizenship of a reseller' => [
            static fn () => self::create(type: EuridContactType::Reseller, countryOfCitizenship: 'IT'),
            'countryOfCitizenship is only for registrants who are natural persons',
        ];
    }

    /**
     * @param \Closure(): mixed $create
     */
    #[DataProvider('invalidCreates')]
    public function testInvalidCreatesAreRejected(\Closure $create, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $create();
    }

    public function testValidUpdatesAreAccepted(): void
    {
        new EuridContactUpdateData(
            new ContactUpdateData('c1', newPostalInfo: [self::postalInfo()], newVoice: new Phone('+32.2123')),
            newNaturalPerson: true,
            newLang: 'nl',
            newVat: 'BE0123456789',
        );
        new EuridContactUpdateData(new ContactUpdateData('c1', newEmail: 'ann@example.eu'));

        $this->expectNotToPerformAssertions();
    }

    /**
     * @return iterable<string, array{\Closure(): mixed, string}>
     */
    public static function invalidUpdates(): iterable
    {
        yield 'status' => [
            static fn () => new EuridContactUpdateData(
                new ContactUpdateData('c1', addStatuses: [ContactStatus::ClientDeleteProhibited]),
            ),
            'statuses cannot be updated (2102)',
        ];
        yield 'postalInfo int' => [
            static fn () => new EuridContactUpdateData(
                new ContactUpdateData('c1', newPostalInfo: [self::postalInfo(PostalInfoType::Int)]),
            ),
            'type "loc" (2306)',
        ];
        yield 'voice extension' => [
            static fn () => new EuridContactUpdateData(
                new ContactUpdateData('c1', newVoice: new Phone('+32.21234567', '1')),
            ),
            'extensions (x) are not supported',
        ];
        yield 'disclose' => [
            static fn () => new EuridContactUpdateData(
                new ContactUpdateData('c1', newDisclose: new Disclose(false, email: true)),
            ),
            'disclose is not supported',
        ];
        yield 'authInfo' => [
            static fn () => new EuridContactUpdateData(new ContactUpdateData('c1', newAuthInfo: 'secret')),
            'authInfo is not used',
        ];
        yield 'language' => [
            static fn () => new EuridContactUpdateData(new ContactUpdateData('c1'), newLang: 'english'),
            'two-letter code',
        ];
    }

    /**
     * @param \Closure(): mixed $update
     */
    #[DataProvider('invalidUpdates')]
    public function testInvalidUpdatesAreRejected(\Closure $update, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $update();
    }
}
