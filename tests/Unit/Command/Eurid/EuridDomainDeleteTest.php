<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Eurid;

use Eppresso\Command\Domain\Dto\Eurid\EuridDomainDeleteData;
use Eppresso\Command\Eurid\EuridDomainDelete;
use Eppresso\Enum\Eurid\EuridDomainDeleteMode;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

/**
 * EURid domain:delete, Registration Guidelines Part 2 (June 2026), §6.8.
 */
final class EuridDomainDeleteTest extends TestCase
{
    public function testTheDeletionDateIsSentInUtc(): void
    {
        $summer = new \DateTimeImmutable('2027-07-01 00:00:00', new \DateTimeZone('Europe/Brussels'));
        $xml    = (new EuridDomainDelete(EuridDomainDeleteData::scheduled('example.eu', $summer)))->toXml();

        self::assertStringContainsString('<domain-ext:delDate>2027-06-30T22:00:00.0Z</domain-ext:delDate>', $xml);
    }

    public function testMillisecondsAreKept(): void
    {
        $date = new \DateTimeImmutable('2027-01-15T10:20:30.250Z');
        $xml  = (new EuridDomainDelete(EuridDomainDeleteData::scheduled('example.eu', $date)))->toXml();

        self::assertStringContainsString('<domain-ext:delDate>2027-01-15T10:20:30.25Z</domain-ext:delDate>', $xml);
    }

    public function testADateInThePastIsAccepted(): void
    {
        $data = EuridDomainDeleteData::scheduled('example.eu', new \DateTimeImmutable('-10 days'));

        self::assertSame(EuridDomainDeleteMode::Scheduled, $data->mode);
    }

    public function testADateMoreThanTenYearsAheadIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('more than 10 years in the future (2306)');

        EuridDomainDeleteData::scheduled('example.eu', new \DateTimeImmutable('+10 years +1 day'));
    }

    public function testOnlyTheImmediateModeSendsAPlainDelete(): void
    {
        $immediate = (new EuridDomainDelete(EuridDomainDeleteData::immediate('example.eu')))->toXml();
        $cancel    = (new EuridDomainDelete(EuridDomainDeleteData::cancelScheduled('example.eu')))->toXml();

        self::assertStringNotContainsString('<extension', $immediate);
        self::assertStringContainsString('<domain-ext:cancel/>', $cancel);
        self::assertStringNotContainsString('domain-ext:schedule', $cancel);
    }

    public function testNoModeIsRetrySafe(): void
    {
        foreach (
            [
                EuridDomainDeleteData::scheduled('example.eu', new \DateTimeImmutable('+1 day')),
                EuridDomainDeleteData::cancelScheduled('example.eu'),
                EuridDomainDeleteData::immediate('example.eu'),
            ] as $data
        ) {
            self::assertFalse((new EuridDomainDelete($data))->isRetrySafe());
        }
    }

    public function testTheResponseTellsAScheduledDeletionFromADeletedDomain(): void
    {
        $scheduled = (new EuridDomainDelete(
            EuridDomainDeleteData::scheduled('example.eu', new \DateTimeImmutable('+1 day')),
        ))->parseResponse($this->fixture('domain-delete-scheduled-response.xml'));
        $immediate = (new EuridDomainDelete(EuridDomainDeleteData::immediate('example.eu')))
            ->parseResponse($this->fixture('domain-delete-immediate-response.xml'));
        $cancelled = (new EuridDomainDelete(EuridDomainDeleteData::cancelScheduled('example.eu')))
            ->parseResponse($this->fixture('domain-delete-cancel-response.xml'));

        self::assertTrue($scheduled->isScheduled());
        self::assertFalse($scheduled->isDeleted());
        self::assertTrue($immediate->isDeleted());
        self::assertFalse($immediate->isScheduled());
        self::assertFalse($cancelled->isDeleted());
        self::assertSame(EuridDomainDeleteMode::CancelScheduled, $cancelled->mode);
    }

    private function fixture(string $name): XmlParser
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/eurid/' . $name);
        self::assertIsString($xml);

        return new XmlParser($xml);
    }
}
