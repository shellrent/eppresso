<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Eurid;

use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactCreateData;
use Eppresso\Command\Eurid\EuridContactCreate;
use Eppresso\Enum\Eurid\EuridContactType;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;
use PHPUnit\Framework\TestCase;

final class EuridContactCreateTest extends TestCase
{
    private function makeData(
        EuridContactType $type = EuridContactType::Registrant,
        bool $naturalPerson = true,
        string $lang = 'en',
        ?string $whoisEmail = null,
        ?string $countryOfCitizenship = null,
    ): EuridContactCreateData {
        return new EuridContactCreateData(
            base: new ContactCreateData(
                id:         'c001',
                postalInfo: [
                    new PostalInfo(
                        type: PostalInfoType::Loc,
                        name: 'Jan De Smet',
                        org:  in_array($type, [EuridContactType::Billing, EuridContactType::Tech], true)
                            ? 'Example nv'
                            : null,
                        addr: new Address(
                            street: ['Rue de la Loi 1'],
                            city: 'Brussels',
                            sp: null,
                            pc: '1000',
                            cc: 'BE',
                        ),
                    ),
                ],
                email:    'jan@example.eu',
                voice:    new Phone(number: '+32.22345678'),
            ),
            type:                 $type,
            naturalPerson:        $naturalPerson,
            lang:                 $lang,
            whoisEmail:           $whoisEmail,
            countryOfCitizenship: $countryOfCitizenship,
        );
    }

    public function testToXmlContainsContactCreate(): void
    {
        $command = new EuridContactCreate($this->makeData());
        $xml     = $command->toXml();

        self::assertStringContainsString('contact:create', $xml);
        self::assertStringContainsString('contact:id', $xml);
        self::assertStringContainsString('jan@example.eu', $xml);
    }

    public function testToXmlContainsContactExtCreate(): void
    {
        $command = new EuridContactCreate($this->makeData(type: EuridContactType::Registrant));
        $xml     = $command->toXml();

        self::assertStringContainsString('contact-ext:create', $xml);
        self::assertStringContainsString('contact-ext:type', $xml);
        self::assertStringContainsString('registrant', $xml);
        self::assertStringContainsString('contact-ext:naturalPerson', $xml);
        self::assertStringContainsString('true', $xml);
        self::assertStringContainsString('contact-ext:lang', $xml);
    }

    public function testToXmlForTechContactHasCorrectType(): void
    {
        $command = new EuridContactCreate($this->makeData(type: EuridContactType::Tech, naturalPerson: false));
        $xml     = $command->toXml();

        self::assertStringContainsString('tech', $xml);
        self::assertStringContainsString('false', $xml);
    }

    public function testToXmlForOnsiteContactUsesOnsiteType(): void
    {
        $xml = (new EuridContactCreate($this->makeData(type: EuridContactType::Onsite)))->toXml();

        self::assertStringContainsString('<contact-ext:type>onsite</contact-ext:type>', $xml);
    }

    public function testToXmlWithWhoisEmailAndCountryOfCitizenship(): void
    {
        $command = new EuridContactCreate($this->makeData(
            whoisEmail:           'whois@example.eu',
            countryOfCitizenship: 'BE',
        ));
        $xml = $command->toXml();

        self::assertStringContainsString('contact-ext:whoisEmail', $xml);
        self::assertStringContainsString('whois@example.eu', $xml);
        self::assertStringContainsString('contact-ext:countryOfCitizenship', $xml);
        self::assertStringContainsString('BE', $xml);
    }

    public function testToXmlContainsClTRID(): void
    {
        $command = new EuridContactCreate($this->makeData());
        $xml     = $command->toXml();

        self::assertStringContainsString('clTRID', $xml);
    }

    public function testConstructorThrowsWhenNoPostalInfo(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $command = new EuridContactCreate(new EuridContactCreateData(
            base: new ContactCreateData(
                id:         'c001',
                postalInfo: [],
                email:      'test@example.eu',
                voice:      null,
            ),
            type:          EuridContactType::Tech,
            naturalPerson: false,
            lang:          'en',
        ));
    }
}
