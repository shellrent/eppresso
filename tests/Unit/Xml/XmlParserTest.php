<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Xml;

use Eppresso\Enum\PeriodUnit;
use Eppresso\Exception\EppParseException;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class XmlParserTest extends TestCase
{
    private const string SUCCESS_XML = <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <epp xmlns="urn:ietf:params:xml:ns:epp-1.0">
          <response>
            <result code="1000">
              <msg lang="en">Command completed successfully</msg>
            </result>
            <trID>
              <clTRID>ABC-12345</clTRID>
              <svTRID>srv-00001</svTRID>
            </trID>
          </response>
        </epp>
        XML;

    private const string ERROR_XML = <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <epp xmlns="urn:ietf:params:xml:ns:epp-1.0">
          <response>
            <result code="2303">
              <msg lang="en">Object does not exist</msg>
              <extValue>
                <value/>
                <reason lang="en">Domain example.it not found</reason>
              </extValue>
            </result>
            <trID>
              <clTRID>CLI-001</clTRID>
              <svTRID>SRV-002</svTRID>
            </trID>
          </response>
        </epp>
        XML;

    private const string IT_REASON_CODE_XML = <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <epp xmlns="urn:ietf:params:xml:ns:epp-1.0"
             xmlns:extepp="http://www.nic.it/ITNIC-EPP/extepp-2.0">
          <response>
            <result code="2304">
              <msg lang="en">Object status prohibits operation</msg>
              <extValue>
                <value>
                  <extepp:reasonCode>9026</extepp:reasonCode>
                </value>
                <reason lang="en">Domain has status pendingUpdate</reason>
              </extValue>
            </result>
            <trID>
              <clTRID>CLI-003</clTRID>
              <svTRID>SRV-004</svTRID>
            </trID>
          </response>
        </epp>
        XML;

    public function testGetResultCodeSuccess(): void
    {
        $parser = new XmlParser(self::SUCCESS_XML);
        self::assertSame(1000, $parser->getResultCode());
    }

    public function testGetResultCodeError(): void
    {
        $parser = new XmlParser(self::ERROR_XML);
        self::assertSame(2303, $parser->getResultCode());
    }

    public function testIsSuccessTrue(): void
    {
        $parser = new XmlParser(self::SUCCESS_XML);
        self::assertTrue($parser->isSuccess());
    }

    public function testIsSuccessFalse(): void
    {
        $parser = new XmlParser(self::ERROR_XML);
        self::assertFalse($parser->isSuccess());
    }

    public function testGetResultMsg(): void
    {
        $parser = new XmlParser(self::SUCCESS_XML);
        self::assertSame('Command completed successfully', $parser->getResultMsg());
    }

    public function testGetReason(): void
    {
        $parser = new XmlParser(self::ERROR_XML);
        self::assertSame('Domain example.it not found', $parser->getReason());
    }

    public function testGetReasonNullWhenAbsent(): void
    {
        $parser = new XmlParser(self::SUCCESS_XML);
        self::assertNull($parser->getReason());
    }

    public function testGetClTRID(): void
    {
        $parser = new XmlParser(self::SUCCESS_XML);
        self::assertSame('ABC-12345', $parser->getClTRID());
    }

    public function testGetSvTRID(): void
    {
        $parser = new XmlParser(self::SUCCESS_XML);
        self::assertSame('srv-00001', $parser->getSvTRID());
    }

    public function testGetItReasonCode(): void
    {
        $parser = new XmlParser(self::IT_REASON_CODE_XML);
        self::assertSame(9026, $parser->getItReasonCode());
    }

    public function testGetItReasonCodeNullWhenAbsent(): void
    {
        $parser = new XmlParser(self::SUCCESS_XML);
        self::assertNull($parser->getItReasonCode());
    }

    public function testThrowsOnInvalidXml(): void
    {
        $this->expectException(EppParseException::class);
        new XmlParser('this is not xml');
    }

    public function testGetResDataNullWhenAbsent(): void
    {
        $parser = new XmlParser(self::SUCCESS_XML);
        self::assertNull($parser->getResData());
    }

    public function testGetResDataReturnsElement(): void
    {
        $xml = <<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <epp xmlns="urn:ietf:params:xml:ns:epp-1.0"
                 xmlns:domain="urn:ietf:params:xml:ns:domain-1.0">
              <response>
                <result code="1000">
                  <msg lang="en">Command completed successfully</msg>
                </result>
                <resData>
                  <domain:chkData>
                    <domain:cd>
                      <domain:name avail="1">example.it</domain:name>
                    </domain:cd>
                  </domain:chkData>
                </resData>
                <trID>
                  <clTRID>TEST-1</clTRID>
                  <svTRID>SRV-1</svTRID>
                </trID>
              </response>
            </epp>
            XML;

        $parser = new XmlParser($xml);
        self::assertInstanceOf(\DOMElement::class, $parser->getResData());
    }

    public function testOptionalTextReturnsNullForMissingOrEmptyElements(): void
    {
        $parser = new XmlParser(self::SUCCESS_XML);

        self::assertNull($parser->optionalText('//epp:response/epp:resData'));
        self::assertSame('Command completed successfully', $parser->optionalText('//epp:result/epp:msg'));
    }

    public function testFieldExceptionOnErrorResponseDoesNotReportSuccess(): void
    {
        $parser = new XmlParser(self::ERROR_XML);

        $exception = $parser->fieldException('Missing required field domain:name', 'domain:name');

        self::assertSame(2303, $exception->resultCode);
        self::assertFalse($exception->commandSucceeded());
        self::assertSame('domain:name', $exception->field);
    }

    public function testParseEnumRejectsUnknownValues(): void
    {
        $parser = new XmlParser(self::SUCCESS_XML);

        self::assertSame(PeriodUnit::Month, $parser->parseEnum(PeriodUnit::class, 'm', 'domain:period@unit'));

        $this->expectException(EppParseException::class);
        $this->expectExceptionMessage('Unexpected value "d" for domain:period@unit');
        $parser->parseEnum(PeriodUnit::class, 'd', 'domain:period@unit');
    }

    public function testParseExceptionWithoutResponseContextDoesNotReportSuccess(): void
    {
        self::assertFalse((new EppParseException('Malformed XML'))->commandSucceeded());
    }

    public function testAnEmptyResponseIsAParseError(): void
    {
        $this->expectException(\Eppresso\Exception\EppParseException::class);
        $this->expectExceptionMessage('the response is empty');

        new XmlParser(" \n");
    }
}
