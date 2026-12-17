<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Domain;

use Eppresso\Response\Domain\DomainDeleteResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class DomainDeleteResponseTest extends TestCase
{
    private static function loadFixture(string $name): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/rfc/' . $name);
        self::assertNotFalse($xml);
        return new XmlParser($xml);
    }

    public function testReturnsCorrectType(): void
    {
        $response = DomainDeleteResponse::fromXmlParser(self::loadFixture('domain-delete-response.xml'));
        self::assertInstanceOf(DomainDeleteResponse::class, $response);
    }

    public function testResultCode1000(): void
    {
        $response = DomainDeleteResponse::fromXmlParser(self::loadFixture('domain-delete-response.xml'));
        self::assertSame(1000, $response->resultCode);
    }

    public function testTransactionIds(): void
    {
        $response = DomainDeleteResponse::fromXmlParser(self::loadFixture('domain-delete-response.xml'));
        self::assertSame('ABC-12345', $response->clTRID);
        self::assertSame('54321-XYZ', $response->svTRID);
    }

    public function testPendingResponseHasResultCode1001(): void
    {
        $response = DomainDeleteResponse::fromXmlParser(self::loadFixture('domain-delete-response-pending.xml'));
        self::assertSame(1001, $response->resultCode);
    }

    public function testPendingResponseTransactionIds(): void
    {
        $response = DomainDeleteResponse::fromXmlParser(self::loadFixture('domain-delete-response-pending.xml'));
        self::assertSame('ABC-12345', $response->clTRID);
        self::assertSame('54321-XYZ', $response->svTRID);
    }
}
