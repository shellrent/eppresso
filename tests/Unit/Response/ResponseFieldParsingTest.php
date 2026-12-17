<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response;

use Eppresso\Enum\HostStatus;
use Eppresso\Enum\TransferStatus;
use Eppresso\Exception\EppParseException;
use Eppresso\Response\Contact\ContactCreateResponse;
use Eppresso\Response\Domain\DomainCreateResponse;
use Eppresso\Response\Domain\DomainInfoResponse;
use Eppresso\Response\Domain\DomainRenewResponse;
use Eppresso\Response\Domain\DomainTransferResponse;
use Eppresso\Response\Host\HostCreateResponse;
use Eppresso\Response\Host\HostInfoResponse;
use Eppresso\Response\ItCom\ItComDomainCreateResponse;
use Eppresso\Response\ItCom\ItComDomainTransferResponse;
use Eppresso\Response\Session\GreetingResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Responses never invent data: a missing optional field is null, a missing or invalid
 * mandatory field throws EppParseException with the context of the response.
 */
final class ResponseFieldParsingTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../fixtures/xml/';

    private const string DOMAIN = 'xmlns:domain="urn:ietf:params:xml:ns:domain-1.0"';
    private const string HOST   = 'xmlns:host="urn:ietf:params:xml:ns:host-1.0"';

    public function testTransferWithServerCancelledStatus(): void
    {
        $response = DomainTransferResponse::fromXmlParser(
            self::fixture('rfc/domain-transfer-server-cancelled-response.xml'),
        );

        self::assertSame(TransferStatus::ServerCancelled, $response->trStatus);
        self::assertNull($response->exDate);
    }

    public function testItComTransferWithServerCancelledStatus(): void
    {
        $response = ItComDomainTransferResponse::fromXmlParser(
            self::fixture('rfc/domain-transfer-server-cancelled-response.xml'),
        );

        self::assertSame(TransferStatus::ServerCancelled, $response->trStatus);
    }

    public function testEuridTransferRequestWithoutResDataThrowsParseExceptionAfterSuccess(): void
    {
        try {
            DomainTransferResponse::fromXmlParser(self::fixture('eurid/domain-transfer-request-response.xml'));
            self::fail('EppParseException expected.');
        } catch (EppParseException $e) {
            self::assertSame('domain:name', $e->field);
            self::assertNull($e->value);
            self::assertSame(1000, $e->resultCode);
            self::assertSame('transfer-eu-001', $e->clTRID);
            self::assertSame('eurid-488059', $e->svTRID);
            self::assertTrue($e->commandSucceeded());
            self::assertStringContainsString('result code 1000', $e->getMessage());
        }
    }

    public function testSunriseCreateWithoutExDate(): void
    {
        $parser = self::fixture('it-com/domain-create-sunrise-response.xml');

        $response = DomainCreateResponse::fromXmlParser($parser);
        self::assertSame('brand.it.com', $response->name);
        self::assertSame('2026-11-24', $response->crDate->format('Y-m-d'));
        self::assertNull($response->exDate);

        self::assertNull(ItComDomainCreateResponse::fromXmlParser($parser)->exDate);
    }

    public function testRenewWithoutExDate(): void
    {
        $response = DomainRenewResponse::fromXmlParser(self::response(
            '<domain:renData ' . self::DOMAIN . '><domain:name>example.com</domain:name></domain:renData>',
        ));

        self::assertSame('example.com', $response->name);
        self::assertNull($response->exDate);
    }

    /**
     * @return iterable<string, array{\Closure(XmlParser): mixed, string, string, ?string}>
     */
    public static function invalidResponses(): iterable
    {
        $trnData = static fn (string $status = 'pending', string $reDate = '2000-06-08T22:00:00.0Z'): string =>
            '<domain:trnData ' . self::DOMAIN . '><domain:name>example.com</domain:name>'
            . '<domain:trStatus>' . $status . '</domain:trStatus><domain:reID>ClientX</domain:reID>'
            . '<domain:reDate>' . $reDate . '</domain:reDate><domain:acID>ClientY</domain:acID>'
            . '<domain:acDate>2000-06-13T22:00:00.0Z</domain:acDate></domain:trnData>';

        yield 'transfer with unknown status' => [
            DomainTransferResponse::fromXmlParser(...),
            $trnData('serverRejected'),
            'domain:trStatus',
            'serverRejected',
        ];
        yield 'transfer with invalid reDate' => [
            DomainTransferResponse::fromXmlParser(...),
            $trnData(reDate: 'yesterday at noon-ish'),
            'domain:reDate',
            'yesterday at noon-ish',
        ];
        yield 'domain create without crDate' => [
            DomainCreateResponse::fromXmlParser(...),
            '<domain:creData ' . self::DOMAIN . '><domain:name>example.com</domain:name></domain:creData>',
            'domain:crDate',
            null,
        ];
        yield 'domain create with invalid exDate' => [
            DomainCreateResponse::fromXmlParser(...),
            '<domain:creData ' . self::DOMAIN . '><domain:name>example.com</domain:name>'
            . '<domain:crDate>1999-04-03T22:00:00.0Z</domain:crDate><domain:exDate>not a date</domain:exDate>'
            . '</domain:creData>',
            'domain:exDate',
            'not a date',
        ];
        yield 'domain renew without name' => [
            DomainRenewResponse::fromXmlParser(...),
            '<domain:renData ' . self::DOMAIN . '><domain:exDate>2005-04-03T22:00:00.0Z</domain:exDate>'
            . '</domain:renData>',
            'domain:name',
            null,
        ];
        yield 'contact create without crDate' => [
            ContactCreateResponse::fromXmlParser(...),
            '<contact:creData xmlns:contact="urn:ietf:params:xml:ns:contact-1.0"><contact:id>sh8013</contact:id>'
            . '</contact:creData>',
            'contact:crDate',
            null,
        ];
        yield 'host create without crDate' => [
            HostCreateResponse::fromXmlParser(...),
            '<host:creData ' . self::HOST . '><host:name>ns1.example.com</host:name></host:creData>',
            'host:crDate',
            null,
        ];
        yield 'host info with unknown address type' => [
            HostInfoResponse::fromXmlParser(...),
            '<host:infData ' . self::HOST . '><host:name>ns1.example.com</host:name><host:roid>NS1-REP</host:roid>'
            . '<host:status s="ok"/><host:addr ip="v5">192.0.2.2</host:addr><host:clID>ClientY</host:clID>'
            . '</host:infData>',
            'host:addr@ip',
            'v5',
        ];
        yield 'domain info with unknown address type' => [
            DomainInfoResponse::fromXmlParser(...),
            '<domain:infData ' . self::DOMAIN . '><domain:name>example.com</domain:name>'
            . '<domain:roid>EXAMPLE1-REP</domain:roid><domain:status s="ok"/><domain:ns><domain:hostAttr>'
            . '<domain:hostName>ns1.example.com</domain:hostName><domain:hostAddr ip="ipx">192.0.2.2</domain:hostAddr>'
            . '</domain:hostAttr></domain:ns><domain:clID>ClientX</domain:clID></domain:infData>',
            'domain:hostAddr@ip',
            'ipx',
        ];
    }

    /**
     * @param \Closure(XmlParser): mixed $parse
     */
    #[DataProvider('invalidResponses')]
    public function testInvalidMandatoryFieldThrowsParseException(
        \Closure $parse,
        string $resData,
        string $field,
        ?string $value,
    ): void {
        try {
            $parse(self::response($resData));
            self::fail('EppParseException expected.');
        } catch (EppParseException $e) {
            self::assertSame($field, $e->field);
            self::assertSame($value, $e->value);
            self::assertSame(1000, $e->resultCode);
            self::assertSame('cl-001', $e->clTRID);
            self::assertSame('sv-001', $e->svTRID);
            self::assertTrue($e->commandSucceeded());
        }
    }

    public function testHostInfoParsesPendingTransferStatus(): void
    {
        $response = HostInfoResponse::fromXmlParser(self::response(
            '<host:infData ' . self::HOST . '><host:name>ns1.example.com</host:name><host:roid>NS1-REP</host:roid>'
            . '<host:status s="pendingTransfer"/><host:addr>192.0.2.2</host:addr><host:clID>ClientY</host:clID>'
            . '</host:infData>',
        ));

        self::assertSame([HostStatus::PendingTransfer], $response->host->statuses);
    }

    public function testGreetingWithoutSvDateThrowsParseException(): void
    {
        $xml = file_get_contents(self::FIXTURES . 'rfc/greeting-response.xml');
        self::assertIsString($xml);
        $xml = preg_replace('~<svDate>.*?</svDate>~s', '', $xml);
        self::assertIsString($xml);

        $this->expectException(EppParseException::class);
        $this->expectExceptionMessage('svDate');

        GreetingResponse::fromXml($xml);
    }

    private static function fixture(string $name): XmlParser
    {
        $xml = file_get_contents(self::FIXTURES . $name);
        self::assertIsString($xml);

        return new XmlParser($xml);
    }

    private static function response(string $resData): XmlParser
    {
        return new XmlParser(
            '<?xml version="1.0" encoding="UTF-8"?><epp xmlns="urn:ietf:params:xml:ns:epp-1.0"><response>'
            . '<result code="1000"><msg>Command completed successfully</msg></result>'
            . '<resData>' . $resData . '</resData>'
            . '<trID><clTRID>cl-001</clTRID><svTRID>sv-001</svTRID></trID></response></epp>',
        );
    }
}
