<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Host;

use Eppresso\Response\Host\HostDeleteResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class HostDeleteResponseTest extends TestCase
{
    private static function loadFixture(): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/rfc/host-delete-response.xml');
        self::assertNotFalse($xml);
        return new XmlParser($xml);
    }

    public function testReturnsCorrectType(): void
    {
        $response = HostDeleteResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(HostDeleteResponse::class, $response);
    }

    public function testResultCode1000(): void
    {
        $response = HostDeleteResponse::fromXmlParser(self::loadFixture());
        self::assertSame(1000, $response->resultCode);
    }

    public function testTransactionIds(): void
    {
        $response = HostDeleteResponse::fromXmlParser(self::loadFixture());
        self::assertSame('ABC-12345', $response->clTRID);
        self::assertSame('54321-XYZ', $response->svTRID);
    }
}
