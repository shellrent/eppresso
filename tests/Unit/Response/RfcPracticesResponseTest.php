<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response;

use Eppresso\Enum\RgpStatus;
use Eppresso\Exception\EppParseException;
use Eppresso\Response\Domain\DomainInfoResponse;
use Eppresso\Response\ItCom\ItComDomainInfoResponse;
use Eppresso\Response\ItCom\ItComDomainRestoreResponse;
use Eppresso\Response\Session\PollResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

/**
 * RGP statuses (RFC 3915), secure authinfo (RFC 9154) and unhandled namespaces (RFC 9038) in the
 * responses.
 */
final class RfcPracticesResponseTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../fixtures/xml/';

    public function testTheRgpStatusOfADomainInfo(): void
    {
        $generic = DomainInfoResponse::fromXmlParser($this->parser('rfc/domain-info-rgp-response.xml'));
        $itCom   = ItComDomainInfoResponse::fromXmlParser($this->parser('rfc/domain-info-rgp-response.xml'));

        self::assertSame([RgpStatus::AddPeriod], $generic->rgpStatuses);
        self::assertSame([RgpStatus::AddPeriod], $itCom->rgpStatuses);
        self::assertFalse($itCom->isRestorable());
    }

    public function testADomainInRedemptionPeriodIsRestorableEvenWhenRgpWasNotDeclared(): void
    {
        $response = ItComDomainInfoResponse::fromXmlParser(
            $this->parser('rfc/domain-info-unhandled-rgp-response.xml'),
        );

        self::assertSame([RgpStatus::RedemptionPeriod], $response->rgpStatuses);
        self::assertTrue($response->isRestorable());
        self::assertCount(1, $response->unhandledNamespaces);
        self::assertNotNull($response->unhandledNamespace(RfcNamespaces::RGP));
        self::assertSame(
            'urn:ietf:params:xml:ns:rgp-1.0 not in login services',
            $response->unhandledNamespaces[0]->reason,
        );
        self::assertStringContainsString('redemptionPeriod', $response->unhandledNamespaces[0]->toXml());
    }

    public function testTheRestoreResponse(): void
    {
        $response = ItComDomainRestoreResponse::fromXmlParser($this->parser('rfc/domain-update-rgp-response.xml'));

        self::assertSame([RgpStatus::PendingRestore], $response->rgpStatuses);
        self::assertNull($response->fee);
    }

    public function testAnUnknownRgpStatusIsAParseError(): void
    {
        $xml = (string) file_get_contents(self::FIXTURES . 'rfc/domain-update-rgp-response.xml');

        $this->expectException(EppParseException::class);
        ItComDomainRestoreResponse::fromXmlParser(new XmlParser(str_replace('pendingRestore', 'gracePeriod', $xml)));
    }

    public function testAnEmptyAuthInfoTellsTheSponsorThatATransferCodeIsSet(): void
    {
        $xml   = (string) file_get_contents(self::FIXTURES . 'rfc/domain-info-authinfo-set-response.xml');
        $set   = ItComDomainInfoResponse::fromXmlParser(new XmlParser($xml));
        $unset = ItComDomainInfoResponse::fromXmlParser(new XmlParser((string) preg_replace(
            '~<domain:authInfo>.*</domain:authInfo>~s',
            '',
            $xml,
        )));

        self::assertTrue($set->authInfoSet);
        self::assertNull($set->domain->authInfo, 'The registry returns the code empty (RFC 9154 §5.3).');
        self::assertFalse($unset->authInfoSet);
    }

    public function testAPollMessageMovedIntoExtValueIsNotLost(): void
    {
        $response = PollResponse::fromXmlParser($this->parser('rfc/poll-unhandled-response.xml'));

        self::assertSame('1', $response->msgID);
        self::assertNotNull($response->msgData);
        self::assertSame('infData', $response->msgData->localName);
        self::assertSame(RfcNamespaces::DOMAIN, $response->msgData->namespaceURI);
        self::assertSame(
            [RfcNamespaces::DOMAIN, 'urn:ietf:params:xml:ns:changePoll-1.0'],
            array_column($response->unhandledNamespaces, 'namespace'),
        );
        self::assertSame(
            'urn:ietf:params:xml:ns:changePoll-1.0 not in login services',
            $response->unhandledNamespaces[1]->reason,
        );
    }

    public function testTheItComPollMessage(): void
    {
        $response = PollResponse::fromXmlParser($this->parser('it-com/poll-req-transfer-response.xml'));

        self::assertSame('trnData', $response->msgData?->localName);
        self::assertSame([], $response->unhandledNamespaces);
    }

    public function testErrorValuesAreNotUnhandledNamespaces(): void
    {
        $response = PollResponse::fromXmlParser(new XmlParser(
            '<?xml version="1.0" encoding="UTF-8"?><epp xmlns="urn:ietf:params:xml:ns:epp-1.0"><response>'
            . '<result code="2004"><msg>Parameter value range error</msg><extValue><value>'
            . '<domain:period xmlns:domain="urn:ietf:params:xml:ns:domain-1.0">99</domain:period></value>'
            . '<reason>Too long</reason></extValue></result><trID><svTRID>sv-1</svTRID></trID></response></epp>',
        ));

        self::assertSame([], $response->unhandledNamespaces);
    }

    private function parser(string $fixture): XmlParser
    {
        return new XmlParser((string) file_get_contents(self::FIXTURES . $fixture));
    }
}
