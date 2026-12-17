<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\It;

use Eppresso\Exception\EppParseException;
use Eppresso\Response\It\ItDomainCreateResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class ItDomainCreateResponseTest extends TestCase
{
    private static function fixture(string $name): string
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/it/' . $name);
        self::assertIsString($xml, "Fixture not found: $name");

        return $xml;
    }

    public function testPlainCreateHasNoRemappedIdn(): void
    {
        $response = ItDomainCreateResponse::fromXmlParser(new XmlParser(self::fixture('domain-create-response.xml')));

        self::assertNull($response->remappedIdn);
    }

    public function testRemappedIdnReportsTheRequestedAndTheCreatedName(): void
    {
        $response = ItDomainCreateResponse::fromXmlParser(
            new XmlParser(self::fixture('domain-create-remapped-response.xml')),
        );

        self::assertSame('ᾀᾀᾀᾀ.it', $response->name);
        self::assertSame('2014-05-15', $response->crDate->format('Y-m-d'));
        self::assertNotNull($response->remappedIdn);
        self::assertSame('ἀιἀιἀιἀι.it', $response->remappedIdn->requested);
        self::assertSame('ᾀᾀᾀᾀ.it', $response->remappedIdn->created);
        self::assertSame('RTRT-00017', $response->clTRID);
        self::assertSame(21, $response->messageQueue?->count);
    }

    public function testIncompleteRemappedIdnIsAParseError(): void
    {
        $xml = preg_replace(
            '#<extdom:idnCreated>.*</extdom:idnCreated>#u',
            '',
            self::fixture('domain-create-remapped-response.xml'),
        );
        self::assertIsString($xml);

        $this->expectException(EppParseException::class);
        $this->expectExceptionMessage('extdom:idnCreated');

        ItDomainCreateResponse::fromXmlParser(new XmlParser($xml));
    }
}
