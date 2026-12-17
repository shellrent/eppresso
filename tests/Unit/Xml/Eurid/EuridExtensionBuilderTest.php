<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Xml\Eurid;

use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactCreateData;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactUpdateData;
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\DomainUpdateData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainCreateData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainUpdateData;
use Eppresso\Enum\Eurid\EuridContactType;
use Eppresso\Model\Address;
use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Xml\Eurid\EuridExtensionBuilder;
use PHPUnit\Framework\TestCase;

final class EuridExtensionBuilderTest extends TestCase
{
    private function makeDoc(): \DOMDocument
    {
        return new \DOMDocument('1.0', 'UTF-8');
    }

    private function makeContactCreateData(
        EuridContactType $type = EuridContactType::Registrant,
        bool $naturalPerson = true,
        string $lang = 'en',
        ?string $vat = null,
        ?string $whoisEmail = null,
        ?string $countryOfCitizenship = null,
    ): EuridContactCreateData {
        return new EuridContactCreateData(
            base: new ContactCreateData(
                id:         'c001',
                postalInfo: [
                    new PostalInfo(
                        type: PostalInfoType::Loc,
                        name: 'Test User',
                        org:  in_array($type, [EuridContactType::Billing, EuridContactType::Tech], true)
                            ? 'Example nv'
                            : null,
                        addr: new Address(street: ['Street 1'], city: 'Brussels', sp: null, pc: '1000', cc: 'BE'),
                    ),
                ],
                email:    'test@example.eu',
                voice:    new Phone(number: '+32.21234567'),
            ),
            type:                 $type,
            naturalPerson:        $naturalPerson,
            lang:                 $lang,
            vat:                  $vat,
            whoisEmail:           $whoisEmail,
            countryOfCitizenship: $countryOfCitizenship,
        );
    }

    // -------------------------------------------------------------------------
    // buildContactCreate
    // -------------------------------------------------------------------------

    public function testBuildContactCreateContainsType(): void
    {
        $doc  = $this->makeDoc();
        $data = $this->makeContactCreateData(type: EuridContactType::Tech);
        $ext  = EuridExtensionBuilder::buildContactCreate($doc, $data);

        $doc->appendChild($ext);
        $xml = $doc->saveXML();
        self::assertNotFalse($xml);
        self::assertStringContainsString('contact-ext:type', $xml);
        self::assertStringContainsString('tech', $xml);
    }

    public function testBuildContactCreateContainsLangAndNaturalPerson(): void
    {
        $doc  = $this->makeDoc();
        $data = $this->makeContactCreateData(lang: 'nl', naturalPerson: false);
        $ext  = EuridExtensionBuilder::buildContactCreate($doc, $data);

        $doc->appendChild($ext);
        $xml = $doc->saveXML();
        self::assertNotFalse($xml);
        self::assertStringContainsString('contact-ext:lang', $xml);
        self::assertStringContainsString('nl', $xml);
        self::assertStringContainsString('contact-ext:naturalPerson', $xml);
        self::assertStringContainsString('false', $xml);
    }

    public function testBuildContactCreateWithOptionalFields(): void
    {
        $doc  = $this->makeDoc();
        $data = $this->makeContactCreateData(
            vat:                  'BE0999999999',
            whoisEmail:           'whois@example.eu',
            countryOfCitizenship: 'BE',
        );
        $ext = EuridExtensionBuilder::buildContactCreate($doc, $data);

        $doc->appendChild($ext);
        $xml = $doc->saveXML();
        self::assertNotFalse($xml);
        self::assertStringContainsString('contact-ext:vat', $xml);
        self::assertStringContainsString('BE0999999999', $xml);
        self::assertStringContainsString('contact-ext:whoisEmail', $xml);
        self::assertStringContainsString('whois@example.eu', $xml);
        self::assertStringContainsString('contact-ext:countryOfCitizenship', $xml);
        self::assertStringContainsString('BE', $xml);
    }

    public function testBuildContactCreateWithoutOptionalFieldsOmitsThem(): void
    {
        $doc  = $this->makeDoc();
        $data = $this->makeContactCreateData();
        $ext  = EuridExtensionBuilder::buildContactCreate($doc, $data);

        $doc->appendChild($ext);
        $xml = $doc->saveXML();
        self::assertNotFalse($xml);
        self::assertStringNotContainsString('contact-ext:vat', $xml);
        self::assertStringNotContainsString('contact-ext:whoisEmail', $xml);
        self::assertStringNotContainsString('contact-ext:countryOfCitizenship', $xml);
    }

    // -------------------------------------------------------------------------
    // buildContactUpdate
    // -------------------------------------------------------------------------

    /**
     * The official EURid examples (contact-update01, 02) send an empty contact-ext:chg.
     */
    public function testBuildContactUpdateSendsAnEmptyChgWhenNoEuridFieldChanges(): void
    {
        $doc  = $this->makeDoc();
        $data = new EuridContactUpdateData(
            base: new ContactUpdateData(id: 'c001'),
        );

        $doc->appendChild(EuridExtensionBuilder::buildContactUpdate($doc, $data));
        $xml = $doc->saveXML($doc->documentElement);
        self::assertNotFalse($xml);
        self::assertStringContainsString('<contact-ext:chg/>', $xml);
    }

    public function testBuildContactUpdateWithLangChange(): void
    {
        $doc  = $this->makeDoc();
        $data = new EuridContactUpdateData(
            base:    new ContactUpdateData(id: 'c001'),
            newLang: 'de',
        );
        $doc->appendChild(EuridExtensionBuilder::buildContactUpdate($doc, $data));
        $xml = $doc->saveXML();
        self::assertNotFalse($xml);
        self::assertStringContainsString('contact-ext:update', $xml);
        self::assertStringContainsString('contact-ext:chg', $xml);
        self::assertStringContainsString('contact-ext:lang', $xml);
        self::assertStringContainsString('de', $xml);
    }

    // -------------------------------------------------------------------------
    // buildDomainCreate
    // -------------------------------------------------------------------------

    public function testBuildDomainCreateReturnsNullWhenNoExtensionData(): void
    {
        $doc  = $this->makeDoc();
        $data = new EuridDomainCreateData(
            base: new DomainCreateData(
                name:           'example.eu',
                period:         new Period(value: 1, unit: PeriodUnit::Year),
                nameservers:    [],
                registrant:     'c4382948',
                techContact:    'c9876543',
                billingContact: 'c1111111',
            ),
        );

        self::assertNull(EuridExtensionBuilder::buildDomainCreate($doc, $data));
    }

    public function testBuildDomainCreateWithOnsiteContact(): void
    {
        $doc  = $this->makeDoc();
        $data = new EuridDomainCreateData(
            base: new DomainCreateData(
                name:           'example.eu',
                period:         new Period(value: 1, unit: PeriodUnit::Year),
                nameservers:    [],
                registrant:     'c4382948',
                billingContact: 'c1111111',
            ),
            onsiteContacts: ['c2222222'],
        );
        $ext = EuridExtensionBuilder::buildDomainCreate($doc, $data);

        self::assertNotNull($ext);
        $doc->appendChild($ext);
        $xml = $doc->saveXML();
        self::assertNotFalse($xml);
        self::assertStringContainsString('domain-ext:create', $xml);
        self::assertStringContainsString('domain-ext:contact', $xml);
        self::assertStringContainsString('type="onsite"', $xml);
        self::assertStringContainsString('c2222222', $xml);
    }

    public function testBuildDomainCreateWithNsgroupAndKeygroup(): void
    {
        $doc  = $this->makeDoc();
        $data = new EuridDomainCreateData(
            base: new DomainCreateData(
                name:           'example.eu',
                period:         new Period(value: 1, unit: PeriodUnit::Year),
                nameservers:    [],
                registrant:     'c4382948',
                techContact:    'c9876543',
                billingContact: 'c1111111',
            ),
            nsgroups: ['my-nsgroup'],
            keygroup: 'my-keygroup',
        );
        $ext = EuridExtensionBuilder::buildDomainCreate($doc, $data);

        self::assertNotNull($ext);
        $doc->appendChild($ext);
        $xml = $doc->saveXML();
        self::assertNotFalse($xml);
        self::assertStringContainsString('domain-ext:nsgroup', $xml);
        self::assertStringContainsString('my-nsgroup', $xml);
        self::assertStringContainsString('domain-ext:keygroup', $xml);
        self::assertStringContainsString('my-keygroup', $xml);
    }

    // -------------------------------------------------------------------------
    // buildDomainUpdate
    // -------------------------------------------------------------------------

    public function testBuildDomainUpdateReturnsNullWhenNoExtensionChanges(): void
    {
        $doc  = $this->makeDoc();
        $data = new EuridDomainUpdateData(
            base: new DomainUpdateData(
                name:          'example.eu',
                newRegistrant: 'c9999999',
            ),
        );

        self::assertNull(EuridExtensionBuilder::buildDomainUpdate($doc, $data));
    }

    public function testBuildDomainUpdateWithAddAndRemOnsiteContacts(): void
    {
        $doc  = $this->makeDoc();
        $data = new EuridDomainUpdateData(
            base:              new DomainUpdateData(name: 'example.eu'),
            addOnsiteContacts: ['c3333333'],
            remOnsiteContacts: ['c4444444'],
        );
        $ext = EuridExtensionBuilder::buildDomainUpdate($doc, $data);

        self::assertNotNull($ext);
        $doc->appendChild($ext);
        $xml = $doc->saveXML();
        self::assertNotFalse($xml);
        self::assertStringContainsString('domain-ext:update', $xml);
        self::assertStringContainsString('domain-ext:add', $xml);
        self::assertStringContainsString('domain-ext:rem', $xml);
        self::assertStringContainsString('c3333333', $xml);
        self::assertStringContainsString('c4444444', $xml);
    }
}
