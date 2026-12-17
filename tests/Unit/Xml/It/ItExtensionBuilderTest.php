<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Xml\It;

use Eppresso\Enum\It\EntityType;
use Eppresso\Model\It\ItRegistrantData;
use Eppresso\Xml\It\ItExtensionBuilder;
use Eppresso\Xml\Namespace\ItNamespaces;
use PHPUnit\Framework\TestCase;

final class ItExtensionBuilderTest extends TestCase
{
    private function serializeElement(\DOMElement $el): string
    {
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $doc->appendChild($doc->importNode($el, true));
        $xml = $doc->saveXML();
        return $xml !== false ? $xml : '';
    }

    // -------------------------------------------------------------------------
    // buildContactCreate — consent
    // -------------------------------------------------------------------------

    public function testBuildContactCreateConsentFalse(): void
    {
        $doc        = new \DOMDocument('1.0', 'UTF-8');
        $registrant = new ItRegistrantData('IT', EntityType::ItalianAndForeignNaturalPerson, 'RSSMRA64C14G702Q');
        $xml        = $this->serializeElement(ItExtensionBuilder::buildContactCreate($doc, false, $registrant));

        self::assertStringContainsString('<extcon:consentForPublishing>false</extcon:consentForPublishing>', $xml);
        self::assertStringContainsString(ItNamespaces::EXTCON, $xml);
    }

    // -------------------------------------------------------------------------
    // buildContactCreate — with registrant
    // -------------------------------------------------------------------------

    public function testBuildContactCreateWithRegistrantHasRegistrantBlock(): void
    {
        $doc       = new \DOMDocument('1.0', 'UTF-8');
        $registrant = new ItRegistrantData(
            nationalityCode: 'IT',
            entityType:      EntityType::ItalianAndForeignNaturalPerson,
            regCode:         'RSSMRA64C14G702Q',
        );
        $extension = ItExtensionBuilder::buildContactCreate($doc, true, $registrant);
        $xml       = $this->serializeElement($extension);

        self::assertStringContainsString('extcon:registrant', $xml);
        self::assertStringContainsString('IT', $xml);
        self::assertStringContainsString('1', $xml); // entityType value
        self::assertStringContainsString('RSSMRA64C14G702Q', $xml);
    }

    public function testBuildContactCreateWithRegistrantNationalityCode(): void
    {
        $doc        = new \DOMDocument('1.0', 'UTF-8');
        $registrant = new ItRegistrantData('FR', EntityType::ForeignNonNaturalPerson, 'PASSPORT123');
        $extension  = ItExtensionBuilder::buildContactCreate($doc, true, $registrant);
        $xml        = $this->serializeElement($extension);

        self::assertStringContainsString('extcon:nationalityCode', $xml);
        self::assertStringContainsString('FR', $xml);
        self::assertStringContainsString('extcon:entityType', $xml);
        self::assertStringContainsString('7', $xml); // ForeignNonNaturalPerson = 7
        self::assertStringContainsString('extcon:regCode', $xml);
        self::assertStringContainsString('PASSPORT123', $xml);
    }

    // -------------------------------------------------------------------------
    // buildContactCreate — with schoolCode
    // -------------------------------------------------------------------------

    public function testBuildContactCreateWithSchoolCode(): void
    {
        $doc        = new \DOMDocument('1.0', 'UTF-8');
        $registrant = new ItRegistrantData(
            nationalityCode: 'IT',
            entityType:      EntityType::PublicOrganization,
            regCode:         '80231570583',
            schoolCode:      'RMIC8BK005',
        );
        $extension = ItExtensionBuilder::buildContactCreate($doc, true, $registrant);
        $xml       = $this->serializeElement($extension);

        self::assertStringContainsString('extcon:schoolCode', $xml);
        self::assertStringContainsString('RMIC8BK005', $xml);
    }

    public function testBuildContactCreateWithoutSchoolCode(): void
    {
        $doc        = new \DOMDocument('1.0', 'UTF-8');
        $registrant = new ItRegistrantData('IT', EntityType::ItalianAndForeignNaturalPerson, 'RSSMRA64C14G702Q');
        $extension  = ItExtensionBuilder::buildContactCreate($doc, true, $registrant);
        $xml        = $this->serializeElement($extension);

        self::assertStringNotContainsString('extcon:schoolCode', $xml);
    }

    // -------------------------------------------------------------------------
    // buildContactUpdate
    // -------------------------------------------------------------------------

    public function testBuildContactUpdateWithoutConsentReturnsNull(): void
    {
        self::assertNull(ItExtensionBuilder::buildContactUpdate(new \DOMDocument('1.0', 'UTF-8'), null));
    }

    public function testBuildContactUpdateConsentOnly(): void
    {
        $doc    = new \DOMDocument('1.0', 'UTF-8');
        $result = ItExtensionBuilder::buildContactUpdate($doc, true);

        self::assertNotNull($result);
        $xml = $this->serializeElement($result);
        self::assertStringContainsString('extcon:update', $xml);
        self::assertStringContainsString('<extcon:consentForPublishing>true</extcon:consentForPublishing>', $xml);
        self::assertStringNotContainsString('extcon:registrant', $xml);
    }
}
