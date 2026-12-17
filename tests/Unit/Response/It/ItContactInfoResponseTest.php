<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\It;

use Eppresso\Enum\It\EntityType;
use Eppresso\Response\It\ItContactInfoResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class ItContactInfoResponseTest extends TestCase
{
    private function loadFixture(string $name): XmlParser
    {
        $path = __DIR__ . '/../../../fixtures/xml/it/' . $name;
        $xml  = file_get_contents($path);
        self::assertNotFalse($xml, "Fixture not found: $name");
        return new XmlParser($xml);
    }

    // -------------------------------------------------------------------------
    // Registrant contact
    // -------------------------------------------------------------------------

    public function testRegistrantResponseParsesConsentForPublishingTrue(): void
    {
        $parser   = $this->loadFixture('contact-info-registrant-response.xml');
        $response = ItContactInfoResponse::fromXmlParser($parser);

        self::assertTrue($response->contact->consentForPublishing);
    }

    public function testRegistrantResponseHasRegistrantData(): void
    {
        $parser   = $this->loadFixture('contact-info-registrant-response.xml');
        $response = ItContactInfoResponse::fromXmlParser($parser);

        self::assertNotNull($response->contact->registrant);
    }

    public function testRegistrantResponseNationalityCode(): void
    {
        $parser   = $this->loadFixture('contact-info-registrant-response.xml');
        $response = ItContactInfoResponse::fromXmlParser($parser);

        self::assertSame('IT', $response->contact->registrant?->nationalityCode);
    }

    public function testRegistrantResponseEntityType(): void
    {
        $parser   = $this->loadFixture('contact-info-registrant-response.xml');
        $response = ItContactInfoResponse::fromXmlParser($parser);

        self::assertSame(EntityType::ItalianAndForeignNaturalPerson, $response->contact->registrant?->entityType);
    }

    public function testRegistrantResponseRegCode(): void
    {
        $parser   = $this->loadFixture('contact-info-registrant-response.xml');
        $response = ItContactInfoResponse::fromXmlParser($parser);

        self::assertSame('RSSMRA64C14G702Q', $response->contact->registrant?->regCode);
    }

    public function testRegistrantResponseBaseContactData(): void
    {
        $parser   = $this->loadFixture('contact-info-registrant-response.xml');
        $response = ItContactInfoResponse::fromXmlParser($parser);

        self::assertSame('MR0001', $response->contact->base->id);
        self::assertSame('mario.rossi@esempio.it', $response->contact->base->email);
        self::assertNotEmpty($response->contact->base->postalInfo);
        self::assertSame('Mario Rossi', $response->contact->base->postalInfo[0]->name);
    }

    public function testRegistrantResponseTransactionIds(): void
    {
        $parser   = $this->loadFixture('contact-info-registrant-response.xml');
        $response = ItContactInfoResponse::fromXmlParser($parser);

        self::assertSame('ABC-12345', $response->clTRID);
        self::assertSame('fccc34cc-b26d-4fa8-be0d-af08eb33c549', $response->svTRID);
    }

    // -------------------------------------------------------------------------
    // Non-Registrant contact
    // -------------------------------------------------------------------------

    public function testNonRegistrantResponseHasNoRegistrant(): void
    {
        $parser   = $this->loadFixture('contact-info-nonregistrant-response.xml');
        $response = ItContactInfoResponse::fromXmlParser($parser);

        self::assertNull($response->contact->registrant);
    }

    public function testNonRegistrantResponseConsentFalse(): void
    {
        $parser   = $this->loadFixture('contact-info-nonregistrant-response.xml');
        $response = ItContactInfoResponse::fromXmlParser($parser);

        self::assertFalse($response->contact->consentForPublishing);
    }

    public function testNonRegistrantResponseBaseContactId(): void
    {
        $parser   = $this->loadFixture('contact-info-nonregistrant-response.xml');
        $response = ItContactInfoResponse::fromXmlParser($parser);

        self::assertSame('ITC-ADM-001', $response->contact->base->id);
    }
}
