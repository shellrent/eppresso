<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\It;

use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Command\Contact\Dto\It\ItContactUpdateData;
use Eppresso\Command\It\ItContactUpdate;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;
use Eppresso\Xml\Namespace\ItNamespaces;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class ItContactUpdateTest extends TestCase
{
    public function testXmlIsValidDocument(): void
    {
        $base    = new ContactUpdateData(id: 'ITC-001', newEmail: 'new@esempio.it');
        $data    = new ItContactUpdateData($base, newConsentForPublishing: true);
        $command = new ItContactUpdate($data);

        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($command->toXml()));
    }

    public function testXmlContainsRfcContactUpdateBlock(): void
    {
        $base    = new ContactUpdateData(id: 'ITC-001', newEmail: 'new@esempio.it');
        $data    = new ItContactUpdateData($base, newConsentForPublishing: false);
        $command = new ItContactUpdate($data);
        $xml     = $command->toXml();

        self::assertStringContainsString('contact:update', $xml);
        self::assertStringContainsString('ITC-001', $xml);
    }

    public function testXmlContainsExtconUpdateWhenConsentChanges(): void
    {
        $base    = new ContactUpdateData(id: 'ITC-001', newEmail: 'new@esempio.it');
        $data    = new ItContactUpdateData($base, newConsentForPublishing: false);
        $command = new ItContactUpdate($data);
        $xml     = $command->toXml();

        self::assertStringContainsString('extcon:update', $xml);
        self::assertStringContainsString(ItNamespaces::EXTCON, $xml);
        self::assertStringContainsString('extcon:consentForPublishing', $xml);
        self::assertStringContainsString('false', $xml);
    }

    public function testXmlHasNoExtconUpdateWhenOnlyRfcChanges(): void
    {
        $base    = new ContactUpdateData(id: 'ITC-001', newEmail: 'new@esempio.it');
        $data    = new ItContactUpdateData($base); // no .it-specific changes
        $command = new ItContactUpdate($data);
        $xml     = $command->toXml();

        self::assertStringNotContainsString('extcon:update', $xml);
        self::assertStringNotContainsString('extension', $xml);
    }

    public function testXmlExtconUpdateStructure(): void
    {
        $base    = new ContactUpdateData(id: 'ITC-001', newEmail: 'new@esempio.it');
        $data    = new ItContactUpdateData($base, newConsentForPublishing: true);
        $command = new ItContactUpdate($data);

        $dom = new \DOMDocument();
        $dom->loadXML($command->toXml());
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('contact', RfcNamespaces::CONTACT);
        $xpath->registerNamespace('extcon', ItNamespaces::EXTCON);

        $extconUpdate = $xpath->query('//epp:command/epp:extension/extcon:update');
        self::assertNotFalse($extconUpdate);
        self::assertSame(1, $extconUpdate->length);
    }

    public function testNewAddressIsSentWithoutNameAndOrg(): void
    {
        $data = new ItContactUpdateData(
            new ContactUpdateData(id: 'ITC-001'),
            newAddress: new Address(['Via Garibaldi 2'], 'Pisa', 'PI', '56124', 'IT'),
        );

        $xml = (new ItContactUpdate($data))->toXml();

        self::assertStringContainsString(
            '<contact:chg><contact:postalInfo type="loc"><contact:addr><contact:street>Via Garibaldi 2'
            . '</contact:street><contact:city>Pisa</contact:city><contact:sp>PI</contact:sp>'
            . '<contact:pc>56124</contact:pc><contact:cc>IT</contact:cc></contact:addr></contact:postalInfo>',
            $xml,
        );
        self::assertStringNotContainsString('contact:name', $xml);
        self::assertStringNotContainsString('extension', $xml);
    }

    public function testChangingNameOrOrgIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('name and org cannot be changed; pass the new address as newAddress');

        new ItContactUpdateData(new ContactUpdateData(
            id: 'ITC-001',
            newPostalInfo: [new PostalInfo(
                PostalInfoType::Loc,
                'Mario Rossi',
                null,
                new Address(['Via Roma 1'], 'Roma', 'RM', '00100', 'IT'),
            )],
        ));
    }

    public function testFaxIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('reason code 8071');

        new ItContactUpdateData(new ContactUpdateData(id: 'ITC-001', newFax: new Phone('+39.0612345679')));
    }

    public function testConsentOnlyChangeIsAccepted(): void
    {
        $xml = (new ItContactUpdate(new ItContactUpdateData(
            new ContactUpdateData(id: 'ITC-001'),
            newConsentForPublishing: false,
        )))->toXml();

        self::assertStringNotContainsString('contact:chg', $xml);
        self::assertStringContainsString('<extcon:consentForPublishing>false</extcon:consentForPublishing>', $xml);
    }

    public function testNoChangesThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $base = new ContactUpdateData(id: 'ITC-001'); // no RFC changes
        new ItContactUpdate(new ItContactUpdateData($base)); // no .it changes either
    }

    public function testClTRIDIsIncludedInXml(): void
    {
        $base    = new ContactUpdateData(id: 'ITC-001', newEmail: 'new@esempio.it');
        $data    = new ItContactUpdateData($base);
        $command = new ItContactUpdate($data);
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }
}
