<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Xml;

use Eppresso\Enum\FeeApplied;
use Eppresso\Enum\FeeCommandName;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Exception\EppParseException;
use Eppresso\Model\Fee\FeeCharge;
use Eppresso\Model\Fee\FeeCheckCommand;
use Eppresso\Model\Period;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

/**
 * The generic fee-1.0 extension (RFC 8748), with the examples of RFC 8748 §5.
 */
final class FeeXmlTest extends TestCase
{
    private const string RFC = __DIR__ . '/../../fixtures/xml/rfc/';

    public function testEveryCheckResultOfTheRfcExample(): void
    {
        $data = FeeXml::parseCheck($this->parser('domain-check-fee-response.xml'));

        self::assertNotNull($data);
        self::assertSame('USD', $data->currency);
        self::assertCount(3, $data->results);

        $premium = $data->resultFor('example.com');
        self::assertNotNull($premium);
        self::assertTrue($premium->available);
        self::assertSame('Premium', $premium->class);
        self::assertSame(
            [FeeCommandName::Create, FeeCommandName::Renew, FeeCommandName::Transfer, FeeCommandName::Restore],
            array_map(static fn ($command) => $command->name, $premium->commands),
        );
        $create = $premium->commands[0];
        self::assertEquals(new Period(2), $create->period);
        self::assertFalse($create->standard);
        self::assertSame('10.00', $create->total());
        self::assertSame('Registration Fee', $create->fees[0]->description);
        self::assertTrue($create->fees[0]->refundable);
        self::assertSame('P5D', $create->fees[0]->gracePeriod);
        self::assertNull($premium->commands[3]->period, 'Restore has no period.');
        self::assertNull($premium->commands[3]->fees[0]->refundable);

        self::assertTrue($data->results[1]->commands[0]->standard);

        $unavailable = $data->results[2];
        self::assertFalse($unavailable->available);
        self::assertSame([], $unavailable->commands[0]->fees);
        self::assertSame('0', $unavailable->commands[0]->total());
        self::assertSame('Only 1 year registration periods are valid.', $unavailable->commands[0]->reason);
    }

    public function testFeesAndCreditsAreSummed(): void
    {
        $data = FeeXml::parseCheck(new XmlParser($this->response(
            '<fee:chkData><fee:currency>EUR</fee:currency><fee:cd><fee:objID>example.org</fee:objID>'
            . '<fee:command name="custom" customName="sync" phase="custom" subphase="landrush">'
            . '<fee:period unit="m">6</fee:period>'
            . '<fee:fee description="Sync" applied="delayed">10.50</fee:fee><fee:fee>0.255</fee:fee>'
            . '<fee:credit description="Promo">-2.75</fee:credit></fee:command></fee:cd></fee:chkData>',
        )));

        self::assertNotNull($data);
        $result = $data->results[0];
        self::assertTrue($result->available, 'avail defaults to 1.');
        $command = $result->commands[0];
        self::assertSame(FeeCommandName::Custom, $command->name);
        self::assertSame('sync', $command->customName);
        self::assertSame('custom', $command->phase);
        self::assertSame('landrush', $command->subphase);
        self::assertEquals(new Period(6, PeriodUnit::Month), $command->period);
        self::assertCount(2, $command->fees);
        self::assertSame(FeeApplied::Delayed, $command->fees[0]->applied);
        self::assertSame('Promo', $command->credits[0]->description);
        self::assertSame('8.005', $command->total());
    }

    /**
     * @return iterable<string, array{string, string, string, ?string, ?string, ?string}>
     */
    public static function transactions(): iterable
    {
        yield 'create' => ['domain-create-fee-response.xml', 'creData', '5.00', '-5.00', '1000.00', null];
        yield 'delete with a credit' => ['domain-delete-fee-response.xml', 'delData', '-5.00', '1005.00', null, null];
        yield 'renew' => ['domain-renew-fee-response.xml', 'renData', '5.00', '1000.00', null, null];
        yield 'transfer' => ['domain-transfer-fee-response.xml', 'trnData', '5.00', null, null, null];
        yield 'transfer query' => ['domain-transfer-query-fee-response.xml', 'trnData', '5.00', null, null, '1y'];
        yield 'update' => ['domain-update-fee-response.xml', 'updData', '5.00', null, null, null];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('transactions')]
    public function testTransactionData(
        string $fixture,
        string $element,
        string $total,
        ?string $balance,
        ?string $creditLimit,
        ?string $period,
    ): void {
        $data = FeeXml::parseTransaction($this->parser($fixture), $element);

        self::assertNotNull($data);
        self::assertSame('USD', $data->currency);
        self::assertSame($total, $data->total());
        self::assertSame($balance, $data->balance);
        self::assertSame($creditLimit, $data->creditLimit);
        self::assertSame($period, $data->period !== null ? $data->period->value . $data->period->unit->value : null);
    }

    public function testTheCreditOfADelete(): void
    {
        $data = FeeXml::parseTransaction($this->parser('domain-delete-fee-response.xml'), 'delData');

        self::assertNotNull($data);
        self::assertSame([], $data->fees);
        self::assertSame('AGP Credit', $data->credits[0]->description);
        self::assertSame('-5.00', $data->credits[0]->amount);
    }

    public function testNoExtensionGivesNull(): void
    {
        $parser = $this->parser('domain-create-fee-response.xml');

        self::assertNull(FeeXml::parseTransaction($parser, 'renData'));
        self::assertNull(FeeXml::parseCheck($parser));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidResponses(): iterable
    {
        yield 'amount' => [
            '<fee:creData><fee:currency>USD</fee:currency><fee:fee>ten</fee:fee></fee:creData>',
            'fee:fee',
        ];
        yield 'balance' => ['<fee:creData><fee:balance>1,000</fee:balance></fee:creData>', 'fee:balance'];
        yield 'applied' => ['<fee:creData><fee:fee applied="later">1</fee:fee></fee:creData>', 'applied'];
        yield 'refundable' => ['<fee:creData><fee:fee refundable="yes">1</fee:fee></fee:creData>', '@refundable'];
        yield 'period unit' => ['<fee:creData><fee:period unit="d">1</fee:period></fee:creData>', 'fee:period/@unit'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidResponses')]
    public function testInvalidValuesAreParseErrors(string $extension, string $field): void
    {
        $this->expectException(EppParseException::class);
        $this->expectExceptionMessage($field);

        FeeXml::parseTransaction(new XmlParser($this->response($extension)), 'creData');
    }

    public function testCheckCommandAttributes(): void
    {
        $dom       = new \DOMDocument();
        $extension = $dom->appendChild($dom->createElement('extension'));
        FeeXml::appendCheck($dom, $extension, [
            new FeeCheckCommand(FeeCommandName::Custom, new Period(1), customName: 'sync', phase: 'sunrise'),
            new FeeCheckCommand(FeeCommandName::Create, phase: 'custom', subphase: 'landrush'),
        ], 'EUR');

        self::assertSame(
            '<extension><fee:check xmlns:fee="' . RfcNamespaces::FEE . '"><fee:currency>EUR</fee:currency>'
            . '<fee:command name="custom" customName="sync" phase="sunrise"><fee:period unit="y">1</fee:period>'
            . '</fee:command><fee:command name="create" phase="custom" subphase="landrush"/></fee:check></extension>',
            $dom->saveXML($extension),
        );
    }

    public function testTransformWithoutCurrency(): void
    {
        $dom       = new \DOMDocument();
        $extension = $dom->appendChild($dom->createElement('extension'));
        FeeXml::appendTransform($dom, $extension, 'update', new FeeCharge('0'));

        self::assertSame(
            '<extension><fee:update xmlns:fee="' . RfcNamespaces::FEE . '"><fee:fee>0</fee:fee></fee:update>'
            . '</extension>',
            $dom->saveXML($extension),
        );
    }

    private function parser(string $fixture): XmlParser
    {
        return new XmlParser((string) file_get_contents(self::RFC . $fixture));
    }

    private function response(string $extension): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><epp xmlns="urn:ietf:params:xml:ns:epp-1.0"><response>'
            . '<result code="1000"><msg>ok</msg></result><extension>'
            . str_replace('<fee:creData>', '<fee:creData xmlns:fee="' . RfcNamespaces::FEE . '">', str_replace(
                '<fee:chkData>',
                '<fee:chkData xmlns:fee="' . RfcNamespaces::FEE . '">',
                $extension,
            ))
            . '</extension><trID><svTRID>sv-1</svTRID></trID></response></epp>';
    }
}
