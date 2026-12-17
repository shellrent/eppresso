<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Contact;

use Eppresso\Response\Contact\ContactCheckResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class ContactCheckResponseTest extends TestCase
{
    private static function loadFixture(): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/rfc/contact-check-response.xml');
        self::assertNotFalse($xml);
        return new XmlParser($xml);
    }

    public function testReturnsCorrectType(): void
    {
        $response = ContactCheckResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(ContactCheckResponse::class, $response);
    }

    public function testResultsCount(): void
    {
        $response = ContactCheckResponse::fromXmlParser(self::loadFixture());
        self::assertCount(3, $response->results);
    }

    public function testAvailableContact(): void
    {
        $response = ContactCheckResponse::fromXmlParser(self::loadFixture());
        $result   = $response->results[0];

        self::assertSame('sh8013', $result->id);
        self::assertTrue($result->available);
        self::assertNull($result->reason);
    }

    public function testUnavailableContactWithReason(): void
    {
        $response = ContactCheckResponse::fromXmlParser(self::loadFixture());
        $result   = $response->results[1];

        self::assertSame('sah8013', $result->id);
        self::assertFalse($result->available);
        self::assertSame('In use', $result->reason);
    }

    public function testTransactionIds(): void
    {
        $response = ContactCheckResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ABC-12345', $response->clTRID);
        self::assertSame('54322-XYZ', $response->svTRID);
    }
}
