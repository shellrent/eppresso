<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Domain;

use Eppresso\Response\Domain\DomainUpdateResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class DomainUpdateResponseTest extends TestCase
{
    private static function loadFixture(): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/rfc/domain-update-response.xml');
        self::assertNotFalse($xml);
        return new XmlParser($xml);
    }

    public function testReturnsCorrectType(): void
    {
        $response = DomainUpdateResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(DomainUpdateResponse::class, $response);
    }

    public function testResultCode(): void
    {
        $response = DomainUpdateResponse::fromXmlParser(self::loadFixture());
        self::assertSame(1000, $response->resultCode);
    }

    public function testTransactionIds(): void
    {
        $response = DomainUpdateResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ABC-12345', $response->clTRID);
        self::assertSame('54322-XYZ', $response->svTRID);
    }
}
