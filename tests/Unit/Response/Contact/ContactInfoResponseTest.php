<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Contact;

use Eppresso\Enum\ContactStatus;
use Eppresso\Response\Contact\ContactInfoResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class ContactInfoResponseTest extends TestCase
{
    private static function loadFixture(): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/rfc/contact-info-response.xml');
        self::assertNotFalse($xml);
        return new XmlParser($xml);
    }

    public function testReturnsCorrectType(): void
    {
        $response = ContactInfoResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(ContactInfoResponse::class, $response);
    }

    public function testContactId(): void
    {
        $response = ContactInfoResponse::fromXmlParser(self::loadFixture());
        self::assertSame('sh8013', $response->contact->id);
    }

    public function testContactRoid(): void
    {
        $response = ContactInfoResponse::fromXmlParser(self::loadFixture());
        self::assertSame('SH8013-REP', $response->contact->roid);
    }

    public function testStatuses(): void
    {
        $response = ContactInfoResponse::fromXmlParser(self::loadFixture());
        self::assertCount(2, $response->contact->statuses);
        self::assertContains(ContactStatus::Linked, $response->contact->statuses);
        self::assertContains(ContactStatus::ClientDeleteProhibited, $response->contact->statuses);
    }

    public function testPostalInfo(): void
    {
        $response = ContactInfoResponse::fromXmlParser(self::loadFixture());
        $pi       = $response->contact->postalInfo;

        self::assertCount(1, $pi);
        self::assertSame('John Doe', $pi[0]->name);
        self::assertSame('Example Inc.', $pi[0]->org);
        self::assertSame('Dulles', $pi[0]->addr->city);
        self::assertSame('US', $pi[0]->addr->cc);
        self::assertSame(['123 Example Dr.', 'Suite 100'], $pi[0]->addr->street);
    }

    public function testVoiceWithExtension(): void
    {
        $response = ContactInfoResponse::fromXmlParser(self::loadFixture());
        $voice    = $response->contact->voice;

        self::assertNotNull($voice);
        self::assertSame('+1.7035555555', $voice->number);
        self::assertSame('1234', $voice->ext);
    }

    public function testFax(): void
    {
        $response = ContactInfoResponse::fromXmlParser(self::loadFixture());
        $fax      = $response->contact->fax;

        self::assertNotNull($fax);
        self::assertSame('+1.7035555556', $fax->number);
        self::assertNull($fax->ext);
    }

    public function testEmail(): void
    {
        $response = ContactInfoResponse::fromXmlParser(self::loadFixture());
        self::assertSame('jdoe@example.com', $response->contact->email);
    }

    public function testDates(): void
    {
        $response = ContactInfoResponse::fromXmlParser(self::loadFixture());
        $contact  = $response->contact;

        self::assertInstanceOf(\DateTimeImmutable::class, $contact->crDate);
        self::assertInstanceOf(\DateTimeImmutable::class, $contact->upDate);
        self::assertInstanceOf(\DateTimeImmutable::class, $contact->trDate);
        self::assertSame('1999', $contact->crDate->format('Y'));
    }

    public function testAuthInfo(): void
    {
        $response = ContactInfoResponse::fromXmlParser(self::loadFixture());
        self::assertSame('2fooBAR', $response->contact->authInfo);
    }

    public function testDisclose(): void
    {
        $response = ContactInfoResponse::fromXmlParser(self::loadFixture());
        $disclose = $response->contact->disclose;

        self::assertNotNull($disclose);
        self::assertFalse($disclose->flag);
        self::assertTrue($disclose->voice);
        self::assertTrue($disclose->email);
        self::assertFalse($disclose->fax);
    }

    public function testTransactionIds(): void
    {
        $response = ContactInfoResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ABC-12345', $response->clTRID);
        self::assertSame('54322-XYZ', $response->svTRID);
    }
}
