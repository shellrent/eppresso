<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Validator\It;

use Eppresso\Enum\It\EntityType;
use Eppresso\Model\It\ItRegistrantData;
use Eppresso\Validator\It\EduItValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * edu.it Registrant rules, addendum v1.0 to the Technical Guidelines, §2.
 */
final class EduItValidatorTest extends TestCase
{
    /**
     * The example of the addendum, §2.
     */
    private static function registrant(
        string $nationality = 'IT',
        EntityType $entityType = EntityType::PublicOrganization,
        string $regCode = '80231570583',
        ?string $schoolCode = 'RMIC8BK005',
    ): ItRegistrantData {
        return new ItRegistrantData($nationality, $entityType, $regCode, $schoolCode);
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function domainNames(): iterable
    {
        yield 'edu.it' => ['scuola.edu.it', true];
        yield 'upper case' => ['SCUOLA.EDU.IT', true];
        yield 'trailing dot' => ['scuola.edu.it.', true];
        yield '.it' => ['scuola.it', false];
        yield 'edu.it in the label' => ['eduit.it', false];
        yield 'not a subdomain' => ['edu.it', false];
    }

    #[DataProvider('domainNames')]
    public function testIsEduItDomain(string $name, bool $expected): void
    {
        self::assertSame($expected, EduItValidator::isEduItDomain($name));
    }

    public function testTheExampleOfTheAddendumIsValid(): void
    {
        EduItValidator::assertRegistrant(self::registrant());
        EduItValidator::assertRegistrant(self::registrant(nationality: 'it'));
        EduItValidator::assertRegistrant(self::registrant(entityType: EntityType::CompanyOrOneMemberCompany));
        EduItValidator::assertRegistrant(self::registrant(entityType: EntityType::NonProfitOrganization));

        self::assertTrue(EduItValidator::isEduItRegistrant(self::registrant()));
    }

    public function testARegistrantWithoutSchoolCodeIsNotAnEduItRegistrant(): void
    {
        $registrant = self::registrant(
            nationality: 'FR',
            entityType:  EntityType::OtherSubjects,
            regCode:     'X',
            schoolCode:  null,
        );

        EduItValidator::assertRegistrant($registrant);
        self::assertFalse(EduItValidator::isEduItRegistrant($registrant));
    }

    /**
     * @return iterable<string, array{ItRegistrantData, string}>
     */
    public static function invalidRegistrants(): iterable
    {
        yield 'empty schoolCode' => [self::registrant(schoolCode: ' '), 'schoolCode'];
        yield 'nationality FR' => [self::registrant(nationality: 'FR'), 'nationality must be IT'];
        foreach ([1, 3, 6, 7] as $type) {
            yield 'entity type ' . $type => [self::registrant(entityType: EntityType::from($type)), '8100'];
        }
        yield 'personal tax code' => [self::registrant(regCode: 'RSSMRA64C14G702Q'), 'numeric tax code'];
        yield 'short tax code' => [self::registrant(regCode: '8023157058'), 'numeric tax code'];
        yield 'VAT number with prefix' => [self::registrant(regCode: 'IT80231570583'), 'numeric tax code'];
    }

    #[DataProvider('invalidRegistrants')]
    public function testEduItRules(ItRegistrantData $registrant, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        EduItValidator::assertRegistrant($registrant);
    }
}
