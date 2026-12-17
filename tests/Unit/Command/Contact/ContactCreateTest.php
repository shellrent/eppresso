<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Contact;

use Eppresso\Command\Contact\ContactCreate;
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Model\Disclose;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class ContactCreateTest extends TestCase
{
    private function makePostalInfo(PostalInfoType $type = PostalInfoType::Int): PostalInfo
    {
        return new PostalInfo(
            type: $type,
            name: 'John Doe',
            org:  'Example Inc.',
            addr: new Address(
                street: ['123 Example Dr.', 'Suite 100'],
                city:   'Dulles',
                sp:     'VA',
                pc:     '20166-6503',
                cc:     'US',
            ),
        );
    }

    private function makeBasicData(): ContactCreateData
    {
        return new ContactCreateData(
            id:         'sh8013',
            postalInfo: [$this->makePostalInfo()],
            email:      'jdoe@example.com',
            voice:      new Phone(number: '+1.7035555555', ext: '1234'),
            fax:        new Phone(number: '+1.7035555556'),
            authInfo:   '2fooBAR',
        );
    }

    public function testXmlIsValidDomDocument(): void
    {
        $command = new ContactCreate($this->makeBasicData());
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()), 'toXml() must produce valid XML');
    }

    public function testXmlContainsContactId(): void
    {
        $command = new ContactCreate($this->makeBasicData());
        $xml = $command->toXml();
        self::assertStringContainsString('contact:id', $xml);
        self::assertStringContainsString('sh8013', $xml);
    }

    public function testXmlContainsPostalInfoWithType(): void
    {
        $command = new ContactCreate($this->makeBasicData());
        $xml = $command->toXml();
        self::assertStringContainsString('type="int"', $xml);
        self::assertStringContainsString('contact:postalInfo', $xml);
        self::assertStringContainsString('John Doe', $xml);
    }

    public function testXmlContainsEmail(): void
    {
        $command = new ContactCreate($this->makeBasicData());
        $xml = $command->toXml();
        self::assertStringContainsString('contact:email', $xml);
        self::assertStringContainsString('jdoe@example.com', $xml);
    }

    public function testXmlContainsAuthInfo(): void
    {
        $command = new ContactCreate($this->makeBasicData());
        $xml = $command->toXml();
        self::assertStringContainsString('contact:authInfo', $xml);
        self::assertStringContainsString('2fooBAR', $xml);
    }

    public function testAuthInfoIsAlwaysSentAndEmptyByDefault(): void
    {
        $data = new ContactCreateData(
            id:         'sh8013',
            postalInfo: [$this->makePostalInfo()],
            email:      'jdoe@example.com',
        );

        $xml = (new ContactCreate($data))->toXml();

        self::assertStringContainsString('<contact:authInfo><contact:pw/></contact:authInfo>', $xml);
    }

    public function testPhoneExtProducesXAttribute(): void
    {
        $command = new ContactCreate($this->makeBasicData());
        $xml = $command->toXml();
        self::assertStringContainsString('x="1234"', $xml);
        self::assertStringContainsString('+1.7035555555', $xml);
    }

    public function testPhoneWithoutExtHasNoXAttribute(): void
    {
        $data = new ContactCreateData(
            id:         'sh8013',
            postalInfo: [$this->makePostalInfo()],
            email:      'jdoe@example.com',
            voice:      new Phone(number: '+1.7035555555'),
        );
        $command = new ContactCreate($data);
        self::assertStringNotContainsString(' x=', $command->toXml());
    }

    public function testEmptyPostalInfoThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ContactCreate(new ContactCreateData(
            id:         'sh8013',
            postalInfo: [],
            email:      'jdoe@example.com',
        ));
    }

    public function testDualPostalInfoProducesTwoBlocks(): void
    {
        $data = new ContactCreateData(
            id:         'sh8013',
            postalInfo: [
                $this->makePostalInfo(PostalInfoType::Int),
                new PostalInfo(
                    type: PostalInfoType::Loc,
                    name: 'Mario Rossi',
                    org:  null,
                    addr: new Address(street: ['Via Roma 1'], city: 'Roma', sp: null, pc: '00100', cc: 'IT'),
                ),
            ],
            email: 'jdoe@example.com',
        );
        $command = new ContactCreate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('type="int"', $xml);
        self::assertStringContainsString('type="loc"', $xml);
        self::assertStringContainsString('John Doe', $xml);
        self::assertStringContainsString('Mario Rossi', $xml);
    }

    public function testDiscloseBlockPresentWhenSet(): void
    {
        $data = new ContactCreateData(
            id:         'sh8013',
            postalInfo: [$this->makePostalInfo()],
            email:      'jdoe@example.com',
            disclose:   new Disclose(flag: false, voice: true, email: true),
        );
        $command = new ContactCreate($data);
        $xml = $command->toXml();

        self::assertStringContainsString('contact:disclose', $xml);
        self::assertStringContainsString('flag="0"', $xml);
    }

    public function testDiscloseBlockAbsentWhenNull(): void
    {
        $command = new ContactCreate($this->makeBasicData());
        self::assertStringNotContainsString('contact:disclose', $command->toXml());
    }

    public function testXmlContainsClTRID(): void
    {
        $command = new ContactCreate($this->makeBasicData());
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }

    public function testXmlContainsContactNamespace(): void
    {
        $command = new ContactCreate($this->makeBasicData());
        self::assertStringContainsString(RfcNamespaces::CONTACT, $command->toXml());
    }

    public function testXmlStructure(): void
    {
        $command = new ContactCreate($this->makeBasicData());
        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('contact', RfcNamespaces::CONTACT);

        $createNodes  = $xpath->query('//epp:epp/epp:command/epp:create');
        $contactNodes = $xpath->query('//epp:command/epp:create/contact:create');

        self::assertNotFalse($createNodes);
        self::assertNotFalse($contactNodes);
        self::assertSame(1, $createNodes->length);
        self::assertSame(1, $contactNodes->length);
    }
}
