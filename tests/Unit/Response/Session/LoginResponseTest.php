<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Session;

use Eppresso\Response\Session\LoginResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class LoginResponseTest extends TestCase
{
    private function parseFixture(string $filename): LoginResponse
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/rfc/' . $filename);
        self::assertNotFalse($xml, 'Fixture file must be readable');
        $parser = new XmlParser($xml);
        return LoginResponse::fromXmlParser($parser);
    }

    public function testSuccessResultCode(): void
    {
        $response = $this->parseFixture('login-response-success.xml');
        self::assertSame(1000, $response->resultCode);
    }

    public function testClTRID(): void
    {
        $response = $this->parseFixture('login-response-success.xml');
        self::assertSame('ABC-12345', $response->clTRID);
    }

    public function testSvTRID(): void
    {
        $response = $this->parseFixture('login-response-success.xml');
        self::assertSame('54321-XYZ', $response->svTRID);
    }
}
