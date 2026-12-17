<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Contact;

use Eppresso\Response\Contact\ContactCreateResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class ContactCreateResponseTest extends TestCase
{
    private static function loadFixture(): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/rfc/contact-create-response.xml');
        self::assertNotFalse($xml);
        return new XmlParser($xml);
    }

    public function testReturnsCorrectType(): void
    {
        $response = ContactCreateResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(ContactCreateResponse::class, $response);
    }

    public function testId(): void
    {
        $response = ContactCreateResponse::fromXmlParser(self::loadFixture());
        self::assertSame('sh8013', $response->id);
    }

    public function testCrDateIsDateTimeImmutable(): void
    {
        $response = ContactCreateResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(\DateTimeImmutable::class, $response->crDate);
    }

    public function testCrDateValue(): void
    {
        $response = ContactCreateResponse::fromXmlParser(self::loadFixture());
        self::assertSame('1999-04-03', $response->crDate->format('Y-m-d'));
    }

    public function testTransactionIds(): void
    {
        $response = ContactCreateResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ABC-12345', $response->clTRID);
        self::assertSame('54321-XYZ', $response->svTRID);
    }
}
