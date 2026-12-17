<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Eurid;

use Eppresso\Model\Eurid\EuridRegistrationLimit;
use Eppresso\Response\Eurid\EuridDnsQualityResponse;
use Eppresso\Response\Eurid\EuridDnssecEligibilityResponse;
use Eppresso\Response\Eurid\EuridGroupCheckResponse;
use Eppresso\Response\Eurid\EuridHitPointsResponse;
use Eppresso\Response\Eurid\EuridKeygroupInfoResponse;
use Eppresso\Response\Eurid\EuridNsgroupInfoResponse;
use Eppresso\Response\Eurid\EuridRegistrarFinanceResponse;
use Eppresso\Response\Eurid\EuridRegistrationLimitResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

/**
 * Registrar data (§10), DNSQuality (chapter 11), DNSSEC eligibility (chapter 12), name server
 * groups (chapter 7) and key groups (chapter 8), on the official examples (Annex D).
 */
final class EuridRegistrarAndGroupResponseTest extends TestCase
{
    public function testFinanceOfAPrePaymentAccount(): void
    {
        $parser  = $this->parser('registrar-finance-prepayment-response.xml');
        $finance = EuridRegistrarFinanceResponse::fromXmlParser($parser)->finance;

        self::assertTrue($finance->isPrePayment());
        self::assertSame('10000.00', $finance->availableAmount);
        self::assertSame('3950.00', $finance->accountBalance);
        self::assertNull($finance->dueAmount);
    }

    public function testFinanceOfAPostPaymentAccount(): void
    {
        $parser  = $this->parser('registrar-finance-postpayment-response.xml');
        $finance = EuridRegistrarFinanceResponse::fromXmlParser($parser)->finance;

        self::assertFalse($finance->isPrePayment());
        self::assertSame('POST_PAYMENT', $finance->paymentMode);
        self::assertSame('10000.00', $finance->accountBalance);
        self::assertSame('0.00', $finance->overdueAmount);
        self::assertSame('0.00', $finance->dueAmount);
        self::assertNull($finance->availableAmount);
    }

    public function testHitPoints(): void
    {
        $normal  = EuridHitPointsResponse::fromXmlParser($this->parser('registrar-hit-points-response.xml'))->hitPoints;
        $blocked = EuridHitPointsResponse::fromXmlParser($this->parser('registrar-hit-points-blocked-response.xml'))
            ->hitPoints;

        self::assertSame(0, $normal->hitPoints);
        self::assertSame(2000, $normal->maxHitPoints);
        self::assertFalse($normal->isBlocked());
        self::assertSame(6, $blocked->hitPoints);
        self::assertTrue($blocked->isBlocked());
        self::assertEquals(new \DateTimeImmutable('2019-11-30T22:59:59.999Z'), $blocked->blockedUntil);
    }

    public function testRegistrationLimits(): void
    {
        $limit   = $this->limit('registration-limit-response.xml');
        $none    = $this->limit('registration-limit-none-response.xml');
        $reached = $this->limit('registration-limit-reached-response.xml');

        self::assertSame(1000, $limit->maxMonthlyRegistrations);
        self::assertFalse($limit->isLimited());
        self::assertNull($none->maxMonthlyRegistrations);
        self::assertSame(0, $none->monthlyRegistrations);
        self::assertTrue($reached->isLimited());
        self::assertSame(1, $reached->monthlyRegistrations);
    }

    public function testDnsQuality(): void
    {
        $quality = EuridDnsQualityResponse::fromXmlParser($this->parser('dns-quality-response.xml'))->dnsQuality;

        self::assertSame('somedomain.eu', $quality->name);
        self::assertSame('10000', $quality->score);
        self::assertEquals(new \DateTimeImmutable('2017-08-17T09:23:44.312Z'), $quality->checkTime);
    }

    public function testDnssecEligibility(): void
    {
        $eligible = EuridDnssecEligibilityResponse::fromXmlParser($this->parser('dnssec-eligibility-response.xml'))
            ->eligibility;
        $idn      = EuridDnssecEligibilityResponse::fromXmlParser($this->parser('dnssec-eligibility-idn-response.xml'))
            ->eligibility;

        self::assertTrue($eligible->eligible);
        self::assertSame(1001, $eligible->code);
        self::assertSame('Eligible for DNSSEC discount', $eligible->message);
        self::assertNull($eligible->idn);
        self::assertFalse($idn->eligible);
        self::assertSame(2000, $idn->code);
        self::assertSame('xn---1522153897567-f9jaaaqc.eu', $idn->idn?->ace);
    }

    public function testNameServerGroupCheck(): void
    {
        $results = EuridGroupCheckResponse::fromXmlParserFor($this->parser('nsgroup-check-response.xml'), 'nsgroup')
            ->results;

        self::assertCount(4, $results);
        self::assertTrue($results[0]->available);
        self::assertSame('my-ns-group', $results[2]->name);
        self::assertFalse($results[2]->available);
        self::assertSame('in use', $results[2]->reason);
    }

    public function testKeyGroupCheck(): void
    {
        $results = EuridGroupCheckResponse::fromXmlParserFor($this->parser('keygroup-check-response.xml'), 'keygroup')
            ->results;

        self::assertCount(2, $results);
        self::assertFalse($results[1]->available);
        self::assertSame('in use', $results[1]->reason);
    }

    public function testNameServerGroupInfoWithIdnNameServers(): void
    {
        $group = EuridNsgroupInfoResponse::fromXmlParser($this->parser('nsgroup-info-response.xml'))->group;

        self::assertSame('nsgroup-1349428719', $group->name);
        self::assertCount(9, $group->nameservers);
        self::assertSame('ns7.xn--e1afmkfd.xn--e1a4c', $group->nameservers[0]);
        self::assertCount(9, $group->idnNames);
        self::assertSame('ns1.пример.ею', $group->idnNames[0]->unicode);
    }

    public function testKeyGroupInfo(): void
    {
        $group = EuridKeygroupInfoResponse::fromXmlParser($this->parser('keygroup-info-response.xml'))->group;

        self::assertSame('keygroup-1350898304165', $group->name);
        self::assertCount(1, $group->keyData);
        self::assertSame(256, $group->keyData[0]->flags);
        self::assertSame(7, $group->keyData[0]->alg);
        self::assertStringStartsWith('AwEAAcTnEOkf', $group->keyData[0]->pubKey);
    }

    private function limit(string $fixture): EuridRegistrationLimit
    {
        return EuridRegistrationLimitResponse::fromXmlParser($this->parser($fixture))->limit;
    }

    private function parser(string $name): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/eurid/' . $name);
        self::assertIsString($xml);

        return new XmlParser($xml);
    }
}
