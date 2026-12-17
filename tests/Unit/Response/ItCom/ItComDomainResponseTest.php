<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\ItCom;

use Eppresso\Enum\RgpStatus;
use Eppresso\Response\ItCom\ItComDomainCheckResponse;
use Eppresso\Response\ItCom\ItComDomainCreateResponse;
use Eppresso\Response\ItCom\ItComDomainInfoResponse;
use Eppresso\Response\ItCom\ItComDomainRestoreResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class ItComDomainResponseTest extends TestCase
{
    public function testDomainCheckParsesFeeData(): void
    {
        $response = ItComDomainCheckResponse::fromXmlParser($this->parser('domain-check-fee-response.xml'));

        self::assertCount(1, $response->results);
        self::assertTrue($response->results[0]->available);
        self::assertNotNull($response->fee);
        self::assertSame('USD', $response->fee->currency);
        self::assertCount(1, $response->fee->results);
        self::assertSame('test-epp3.it.com', $response->fee->results[0]->objectId);
        self::assertSame('standard', $response->fee->results[0]->class);
        self::assertSame('25.00', $response->fee->results[0]->commands[0]->total());
    }

    public function testDomainCheckOfAnUnavailableDomain(): void
    {
        $response = ItComDomainCheckResponse::fromXmlParser(
            $this->parser('domain-check-fee-unavailable-response.xml'),
        );

        $result = $response->fee?->resultFor('test-epp3.it.com');
        self::assertNotNull($result);
        self::assertFalse($result->available);
        self::assertSame('In use', $result->reason);
        self::assertSame([], $result->commands);
        self::assertNull($response->fee?->resultFor('other.it.com'));
    }

    public function testDomainInfoParsesSecDnsData(): void
    {
        $response = ItComDomainInfoResponse::fromXmlParser($this->parser('domain-info-secdns-response.xml'));

        self::assertSame('test-epp2.it.com', $response->domain->name);
        self::assertNotNull($response->secDns);
        self::assertNull($response->secDns->maxSigLife);
        self::assertSame(12345, $response->secDns->dsData[0]->keyTag);
        self::assertSame('49FD46E6C4B45C55D4AC', $response->secDns->dsData[0]->digest);
    }

    /**
     * A reply with keys only (Key Data Interface) used to give a null secDns.
     */
    public function testDomainInfoParsesKeysOnly(): void
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/eurid/domain-info-keys-response.xml');
        self::assertIsString($xml);

        $response = ItComDomainInfoResponse::fromXmlParser(new XmlParser($xml));

        self::assertNotNull($response->secDns);
        self::assertSame([], $response->secDns->dsData);
        self::assertCount(2, $response->secDns->keyData);
        self::assertSame(256, $response->secDns->keyData[0]->flags);
        self::assertSame(7, $response->secDns->keyData[0]->alg);
    }

    public function testDomainCreateParsesFeeTransactionData(): void
    {
        $response = ItComDomainCreateResponse::fromXmlParser($this->parser('domain-create-fee-response.xml'));

        self::assertSame('test-epp2.it.com', $response->name);
        self::assertNotNull($response->fee);
        self::assertSame('USD', $response->fee->currency);
        self::assertSame('500.0', $response->fee->fees[0]->amount);
        self::assertSame('500.0', $response->fee->total());
        self::assertSame('-500.0', $response->fee->balance);
        self::assertSame('1000.0', $response->fee->creditLimit);
    }

    public function testDomainRestoreParsesRgpAndFeeData(): void
    {
        $response = ItComDomainRestoreResponse::fromXmlParser($this->parser('domain-restore-response.xml'));

        self::assertSame(1000, $response->resultCode);
        self::assertSame([RgpStatus::PendingRestore], $response->rgpStatuses);
        self::assertNotNull($response->fee);
        self::assertSame('10.0', $response->fee->total());
        self::assertSame('UPDATE_DOMAIN-160-38b99e3e-9fbf-4583-9d96-d1fa5e74df7a', $response->svTRID);
    }

    private function parser(string $fixture): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/it-com/' . $fixture);
        self::assertNotFalse($xml);

        return new XmlParser($xml);
    }
}
