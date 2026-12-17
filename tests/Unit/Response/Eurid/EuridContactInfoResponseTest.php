<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Eurid;

use Eppresso\Enum\Eurid\EuridContactType;
use Eppresso\Exception\EppParseException;
use Eppresso\Response\Eurid\EuridContactInfoResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EuridContactInfoResponseTest extends TestCase
{
    private function loadFixture(string $name): XmlParser
    {
        $path = __DIR__ . '/../../../fixtures/xml/eurid/' . $name;
        $xml  = file_get_contents($path);
        self::assertNotFalse($xml, "Fixture not found: $name");
        return new XmlParser($xml);
    }

    /**
     * @return iterable<string, array{string, EuridContactType, bool, ?string, ?string}>
     */
    public static function officialExamples(): iterable
    {
        yield 'contact-info01: tech' => [
            'contact-info-official-tech-response.xml',
            EuridContactType::Tech,
            false,
            'Tech Support Unlimited',
            null,
        ];
        yield 'contact-info02: registrant, natural person' => [
            'contact-info-official-registrant-response.xml',
            EuridContactType::Registrant,
            true,
            null,
            null,
        ];
        yield 'contact-info03: registrant, organisation' => [
            'contact-info-official-organisation-response.xml',
            EuridContactType::Registrant,
            false,
            'ACME Intercontinental',
            'VAT1234567890',
        ];
        yield 'contact-info04: reseller' => [
            'contact-info-official-reseller-response.xml',
            EuridContactType::Reseller,
            true,
            null,
            null,
        ];
    }

    #[DataProvider('officialExamples')]
    public function testOfficialExamplesAreParsed(
        string $fixture,
        EuridContactType $type,
        bool $naturalPerson,
        ?string $org,
        ?string $vat,
    ): void {
        $contact = EuridContactInfoResponse::fromXmlParser($this->loadFixture($fixture))->contact;

        self::assertSame($type, $contact->type);
        self::assertSame($naturalPerson, $contact->naturalPerson);
        self::assertSame('en', $contact->lang);
        self::assertSame($org, $contact->base->postalInfo[0]->org ?? null);
        self::assertSame($vat, $contact->vat);
        self::assertNull($contact->hasReservedDomain);
    }

    public function testRegistrantContactTypeIsParsed(): void
    {
        $parser   = $this->loadFixture('contact-info-registrant-response.xml');
        $response = EuridContactInfoResponse::fromXmlParser($parser);

        self::assertSame(EuridContactType::Registrant, $response->contact->type);
    }

    public function testRegistrantNaturalPersonIsTrue(): void
    {
        $parser   = $this->loadFixture('contact-info-registrant-response.xml');
        $response = EuridContactInfoResponse::fromXmlParser($parser);

        self::assertTrue($response->contact->naturalPerson);
    }

    public function testRegistrantLangIsParsed(): void
    {
        $parser   = $this->loadFixture('contact-info-registrant-response.xml');
        $response = EuridContactInfoResponse::fromXmlParser($parser);

        self::assertSame('nl', $response->contact->lang);
    }

    public function testRegistrantCountryOfCitizenshipIsParsed(): void
    {
        $parser   = $this->loadFixture('contact-info-registrant-response.xml');
        $response = EuridContactInfoResponse::fromXmlParser($parser);

        self::assertSame('BE', $response->contact->countryOfCitizenship);
    }

    public function testRegistrantDomainFlagsOfContactExt14AreParsed(): void
    {
        $contact = EuridContactInfoResponse::fromXmlParser(
            $this->loadFixture('contact-info-registrant-response.xml'),
        )->contact;

        self::assertFalse($contact->hasReservedDomain);
        self::assertFalse($contact->hasDomainOnHold);
        self::assertTrue($contact->hasDomainRegistryLock);
        self::assertFalse($contact->hasDomainRegistrarLock);
    }

    public function testDomainFlagsAreNullForOtherContactTypes(): void
    {
        $parser  = $this->loadFixture('contact-info-tech-response.xml');
        $contact = EuridContactInfoResponse::fromXmlParser($parser)->contact;

        self::assertNull($contact->hasReservedDomain);
        self::assertNull($contact->hasDomainOnHold);
        self::assertNull($contact->hasDomainRegistryLock);
        self::assertNull($contact->hasDomainRegistrarLock);
    }

    public function testRegistrantWhoisEmailIsParsed(): void
    {
        $parser   = $this->loadFixture('contact-info-registrant-response.xml');
        $response = EuridContactInfoResponse::fromXmlParser($parser);

        self::assertSame('whois@example.eu', $response->contact->whoisEmail);
    }

    public function testBaseContactIdIsParsed(): void
    {
        $parser   = $this->loadFixture('contact-info-registrant-response.xml');
        $response = EuridContactInfoResponse::fromXmlParser($parser);

        self::assertSame('c4382948', $response->contact->base->id);
    }

    public function testTechContactTypeIsParsed(): void
    {
        $parser   = $this->loadFixture('contact-info-tech-response.xml');
        $response = EuridContactInfoResponse::fromXmlParser($parser);

        self::assertSame(EuridContactType::Tech, $response->contact->type);
    }

    public function testTechNaturalPersonIsFalse(): void
    {
        $parser   = $this->loadFixture('contact-info-tech-response.xml');
        $response = EuridContactInfoResponse::fromXmlParser($parser);

        self::assertFalse($response->contact->naturalPerson);
    }

    public function testTechVatIsParsed(): void
    {
        $parser   = $this->loadFixture('contact-info-tech-response.xml');
        $response = EuridContactInfoResponse::fromXmlParser($parser);

        self::assertSame('BE0999999999', $response->contact->vat);
    }

    public function testTechCountryOfCitizenshipIsNull(): void
    {
        $parser   = $this->loadFixture('contact-info-tech-response.xml');
        $response = EuridContactInfoResponse::fromXmlParser($parser);

        self::assertNull($response->contact->countryOfCitizenship);
    }

    public function testTransactionIds(): void
    {
        $parser   = $this->loadFixture('contact-info-registrant-response.xml');
        $response = EuridContactInfoResponse::fromXmlParser($parser);

        self::assertSame('eu-contact-info-001', $response->clTRID);
        self::assertSame('srv-eu-ci-001', $response->svTRID);
    }

    public function testOnsiteContactTypeIsParsed(): void
    {
        $response = EuridContactInfoResponse::fromXmlParser($this->withType('onsite'));

        self::assertSame(EuridContactType::Onsite, $response->contact->type);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unknownTypes(): iterable
    {
        yield 'hyphenated on-site' => ['on-site'];
        yield 'unknown role' => ['admin'];
    }

    /**
     * An unknown type used to fall back to Tech without any signal.
     */
    #[DataProvider('unknownTypes')]
    public function testUnknownContactTypeThrowsParseException(string $type): void
    {
        try {
            EuridContactInfoResponse::fromXmlParser($this->withType($type));
            self::fail('EppParseException expected.');
        } catch (EppParseException $e) {
            self::assertSame('contact-ext:type', $e->field);
            self::assertSame($type, $e->value);
            self::assertTrue($e->commandSucceeded());
        }
    }

    public function testMissingExtensionThrowsParseException(): void
    {
        $xml = $this->fixtureXml('contact-info-tech-response.xml');
        $xml = preg_replace('~<extension>.*</extension>~s', '', $xml);
        self::assertIsString($xml);

        $this->expectException(EppParseException::class);
        $this->expectExceptionMessage('contact-ext:infData');

        EuridContactInfoResponse::fromXmlParser(new XmlParser($xml));
    }

    private function withType(string $type): XmlParser
    {
        $xml = preg_replace(
            '~<contact-ext:type>[^<]*</contact-ext:type>~',
            '<contact-ext:type>' . $type . '</contact-ext:type>',
            $this->fixtureXml('contact-info-tech-response.xml'),
            1,
            $count,
        );
        self::assertIsString($xml);
        self::assertSame(1, $count);

        return new XmlParser($xml);
    }

    private function fixtureXml(string $name): string
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/eurid/' . $name);
        self::assertIsString($xml);

        return $xml;
    }
}
