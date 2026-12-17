<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\It;

use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\It\ItContactCreateData;
use Eppresso\Command\It\ItContactCreate;
use Eppresso\Enum\It\EntityType;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Model\It\ItRegistrantData;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;
use Eppresso\Xml\Namespace\ItNamespaces;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Registro.it contact create, Technical Guidelines v4.0 §3.1.1.
 */
final class ItContactCreateTest extends TestCase
{
    private static function postalInfo(
        ?string $org = null,
        string $name = 'Mario Rossi',
        PostalInfoType $type = PostalInfoType::Loc,
        ?string $sp = 'RM',
        ?string $pc = '00100',
        string $cc = 'IT',
    ): PostalInfo {
        return new PostalInfo($type, $name, $org, new Address(['Via Roma 1'], 'Roma', $sp, $pc, $cc));
    }

    /**
     * @param list<PostalInfo>|null $postalInfo
     */
    private static function base(
        string $id = 'ITC-001',
        ?array $postalInfo = null,
        ?Phone $voice = new Phone('+39.0612345678'),
        ?Phone $fax = null,
    ): ContactCreateData {
        return new ContactCreateData(
            id:         $id,
            postalInfo: $postalInfo ?? [self::postalInfo()],
            email:      'mario@esempio.it',
            voice:      $voice,
            fax:        $fax,
        );
    }

    private static function naturalPerson(): ItRegistrantData
    {
        return new ItRegistrantData('IT', EntityType::ItalianAndForeignNaturalPerson, 'RSSMRA64C14G702Q');
    }

    private static function company(string $nationality = 'IT'): ItRegistrantData
    {
        return new ItRegistrantData($nationality, EntityType::CompanyOrOneMemberCompany, '12345678901');
    }

    public function testNaturalPersonWithoutOrgIsAccepted(): void
    {
        $xml = (new ItContactCreate(new ItContactCreateData(self::base(), false, self::naturalPerson())))->toXml();

        self::assertStringNotContainsString('contact:org', $xml);
        self::assertStringNotContainsString('contact:fax', $xml);
        self::assertStringContainsString('<extcon:consentForPublishing>false</extcon:consentForPublishing>', $xml);
    }

    public function testRequestContainsRegistrantExtension(): void
    {
        $data = new ItContactCreateData(
            self::base(postalInfo: [self::postalInfo(org: 'Esempio S.r.l.', name: 'Esempio S.r.l.')]),
            true,
            self::company(),
        );

        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML((new ItContactCreate($data))->toXml()));
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('contact', RfcNamespaces::CONTACT);
        $xpath->registerNamespace('extcon', ItNamespaces::EXTCON);

        self::assertSame(1.0, $xpath->evaluate('count(//epp:command/epp:create/contact:create)'));
        self::assertSame('2', $xpath->evaluate('string(//extcon:create/extcon:registrant/extcon:entityType)'));
        self::assertSame('12345678901', $xpath->evaluate('string(//extcon:registrant/extcon:regCode)'));
        self::assertSame(0.0, $xpath->evaluate('count(//extcon:schoolCode)'));
    }

    public function testEduItRegistrantIncludesSchoolCode(): void
    {
        $name = 'Istituto Comprensivo Esempio';
        $data = new ItContactCreateData(
            self::base(postalInfo: [self::postalInfo(org: $name, name: $name)]),
            true,
            new ItRegistrantData('IT', EntityType::PublicOrganization, '80231570583', 'RMIC8BK005'),
        );

        self::assertStringContainsString(
            '<extcon:schoolCode>RMIC8BK005</extcon:schoolCode>',
            (new ItContactCreate($data))->toXml(),
        );
    }

    /**
     * @return iterable<string, array{\Closure(): ItContactCreateData, string}>
     */
    public static function invalidContacts(): iterable
    {
        yield 'ID with an underscore' => [
            static fn () => new ItContactCreateData(self::base(id: 'ITC_001'), true, self::naturalPerson()),
            '1-16 letters, digits or hyphens',
        ];
        yield 'ID longer than 16 characters' => [
            static fn () => new ItContactCreateData(self::base(id: str_repeat('a', 17)), true, self::naturalPerson()),
            '1-16 letters, digits or hyphens',
        ];
        yield 'ID with the DUP prefix' => [
            static fn () => new ItContactCreateData(self::base(id: 'DUP-001'), true, self::naturalPerson()),
            '"DUP"',
        ];
        yield 'no postalInfo' => [
            static fn () => new ItContactCreateData(self::base(postalInfo: []), true, self::naturalPerson()),
            'exactly one postalInfo',
        ];
        yield 'two postalInfo' => [
            static fn () => new ItContactCreateData(
                self::base(postalInfo: [self::postalInfo(), self::postalInfo(type: PostalInfoType::Int)]),
                true,
                self::naturalPerson(),
            ),
            'exactly one postalInfo',
        ];
        yield 'postalInfo of type int' => [
            static fn () => new ItContactCreateData(
                self::base(postalInfo: [self::postalInfo(type: PostalInfoType::Int)]),
                true,
                self::naturalPerson(),
            ),
            'type "loc"',
        ];
        yield 'no province' => [
            static fn () => new ItContactCreateData(
                self::base(postalInfo: [self::postalInfo(sp: null)]),
                true,
                self::naturalPerson(),
            ),
            'province (sp) and the postal code (pc)',
        ];
        yield 'no postal code' => [
            static fn () => new ItContactCreateData(
                self::base(postalInfo: [self::postalInfo(pc: null)]),
                true,
                self::naturalPerson(),
            ),
            'province (sp) and the postal code (pc)',
        ];
        yield 'no voice' => [
            static fn () => new ItContactCreateData(self::base(voice: null), true, self::naturalPerson()),
            'voice',
        ];
        yield 'fax' => [
            static fn () => new ItContactCreateData(
                self::base(fax: new Phone('+39.0612345679')),
                true,
                self::naturalPerson(),
            ),
            'fax number is not supported (reason code 8071)',
        ];
        yield 'org different from name' => [
            static fn () => new ItContactCreateData(
                self::base(postalInfo: [self::postalInfo(org: 'Rossi S.r.l.')]),
                true,
                self::naturalPerson(),
            ),
            'org must be equal to name',
        ];
        yield 'company without org' => [
            static fn () => new ItContactCreateData(self::base(), true, self::company()),
            'org is required for entity type 2',
        ];
        yield 'company with country different from nationality' => [
            static fn () => new ItContactCreateData(
                self::base(postalInfo: [self::postalInfo(org: 'Mario Rossi', cc: 'FR')]),
                true,
                self::company(),
            ),
            'country (cc) must be equal to the nationality',
        ];
        yield 'company without consent' => [
            static fn () => new ItContactCreateData(
                self::base(postalInfo: [self::postalInfo(org: 'Mario Rossi')]),
                false,
                self::company(),
            ),
            'consentForPublishing must be true for entity type 2',
        ];
    }

    /**
     * @param \Closure(): ItContactCreateData $data
     */
    #[DataProvider('invalidContacts')]
    public function testContactBreakingGuidelinesV4IsRejected(\Closure $data, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $data();
    }

    public function testFreelancerMayDenyConsent(): void
    {
        $data = new ItContactCreateData(
            self::base(postalInfo: [self::postalInfo(org: 'Mario Rossi')]),
            false,
            new ItRegistrantData('IT', EntityType::FreelanceProfessional, '12345678901'),
        );

        self::assertStringContainsString('false', (new ItContactCreate($data))->toXml());
    }

    public function testClTRIDIsIncludedInXml(): void
    {
        $command = new ItContactCreate(new ItContactCreateData(self::base(), true, self::naturalPerson()));

        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }
}
