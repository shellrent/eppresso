<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Eurid;

use Eppresso\Enum\DomainStatus;
use Eppresso\Model\Eurid\EuridDomainAvailability;
use Eppresso\Response\Eurid\EuridDomainCheckResponse;
use Eppresso\Response\Eurid\EuridDomainRenewResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

/**
 * EURid check (§6.2.3) and renew (§6.6.3) on the official examples of the Registrar Extranet.
 */
final class EuridDomainCheckRenewResponseTest extends TestCase
{
    public function testCheckReadsReasonsAndTheAvailableDateOfAQuarantinedDomain(): void
    {
        $results = $this->results('domain-check-response.xml');

        self::assertCount(13, $results);
        self::assertTrue($results['some-domain-info-0000000000.eu']->available);
        self::assertSame('registered', $results['some-domain-info-1349951245.eu']->reason);

        $quarantined = $results['some-domain-info-1349951246.eu'];
        self::assertSame('quarantine', $quarantined->reason);
        self::assertEquals(new \DateTimeImmutable('2023-04-09T09:37:00.000Z'), $quarantined->availableDate);
        self::assertNull($results['some-domain-info-1349951245.eu']->availableDate);
    }

    public function testCheckMatchesTheIdnFormsByName(): void
    {
        $results = $this->results('domain-check-response.xml');

        self::assertSame('xn--andaluca-i2a.eu', $results['andalucía.eu']->idn?->ace);
        self::assertSame('crédit-suisse.eu', $results['crédit-suisse.eu']->idn?->unicode);
        self::assertNull($results['andalucia.eu']->idn);
    }

    public function testCheckReadsTheStatusesOfALockedDomain(): void
    {
        $results = $this->results('domain-check-locked-response.xml');

        self::assertSame([DomainStatus::ServerTransferProhibited], $results['europa.eu']->statuses);
    }

    public function testCheckReadsTheHomoglyphBlocks(): void
    {
        $results = $this->results('domain-check-homoglyph-response.xml');

        $blocked = array_values(array_filter(
            $results,
            static fn (EuridDomainAvailability $r): bool => $r->blockedBy !== [],
        ));
        self::assertCount(1, $blocked);
        self::assertSame(['123.eu'], $blocked[0]->blockedBy);
        self::assertSame('123.xn--e1a4c', $blocked[0]->idn?->ace);
    }

    public function testRenewTellsWhenTheScheduledDeletionWasRemoved(): void
    {
        $removed = EuridDomainRenewResponse::fromXmlParser($this->parser('domain-renew-deletion-removed-response.xml'));
        $plain   = EuridDomainRenewResponse::fromXmlParser($this->parser('domain-renew-response.xml'));

        self::assertTrue($removed->deletionDateRemoved);
        self::assertEquals(new \DateTimeImmutable('2032-02-28T22:59:59.999Z'), $removed->exDate);
        self::assertFalse($plain->deletionDateRemoved);
        self::assertSame('somedomain.eu', $plain->name);
    }

    /**
     * @return array<string, EuridDomainAvailability>
     */
    private function results(string $fixture): array
    {
        $results = [];
        foreach (EuridDomainCheckResponse::fromXmlParser($this->parser($fixture))->results as $result) {
            $results[$result->name] = $result;
        }

        return $results;
    }

    private function parser(string $name): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/eurid/' . $name);
        self::assertIsString($xml);

        return new XmlParser($xml);
    }
}
