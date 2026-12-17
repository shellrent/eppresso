<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Host;

use Eppresso\Response\Host\HostUpdateResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class HostUpdateResponseTest extends TestCase
{
    private static function loadFixture(): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/rfc/host-update-response.xml');
        self::assertNotFalse($xml);
        return new XmlParser($xml);
    }

    public function testReturnsCorrectType(): void
    {
        $response = HostUpdateResponse::fromXmlParser(self::loadFixture());
        self::assertInstanceOf(HostUpdateResponse::class, $response);
    }

    public function testResultCode(): void
    {
        $response = HostUpdateResponse::fromXmlParser(self::loadFixture());
        self::assertSame(1000, $response->resultCode);
    }

    public function testSvTRIDNotEmpty(): void
    {
        $response = HostUpdateResponse::fromXmlParser(self::loadFixture());
        self::assertNotEmpty($response->svTRID);
        self::assertSame('54322-XYZ', $response->svTRID);
    }
}
