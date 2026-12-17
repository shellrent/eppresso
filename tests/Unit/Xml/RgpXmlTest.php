<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Xml;

use Eppresso\Command\Domain\Dto\ItCom\ItComDomainRestoreData;
use Eppresso\Command\ItCom\ItComDomainRestore;
use Eppresso\Model\Rgp\RestoreReport;
use PHPUnit\Framework\TestCase;

/**
 * The restore report of RFC 3915 §4.2.5.
 */
final class RgpXmlTest extends TestCase
{
    public function testTheReportIsSentInsteadOfTheRequest(): void
    {
        $xml = (new ItComDomainRestore(new ItComDomainRestoreData('example.com', report: $this->report())))->toXml();

        self::assertStringContainsString('<rgp:restore op="report"><rgp:report>', $xml);
        self::assertStringNotContainsString('op="request"', $xml);
        self::assertStringContainsString('<rgp:delTime>2003-07-10T22:00:00Z</rgp:delTime>', $xml);
        self::assertStringContainsString('<rgp:resTime>2003-07-20T22:00:00Z</rgp:resTime>', $xml);
        self::assertSame(2, substr_count($xml, '<rgp:statement>'));
        self::assertStringContainsString('<rgp:preData>Before &amp; after</rgp:preData>', $xml);
        self::assertStringNotContainsString('<rgp:other>', $xml);
    }

    public function testWithoutAReportTheRequestIsSent(): void
    {
        $xml = (new ItComDomainRestore(new ItComDomainRestoreData('example.com')))->toXml();

        self::assertStringContainsString('<rgp:restore op="request"/>', $xml);
    }

    public function testTheLanguageGoesOnReasonAndStatements(): void
    {
        $now    = new \DateTimeImmutable();
        $report = new RestoreReport('a', 'b', $now, $now, 'Errore', ['Uno'], lang: 'it');
        $xml    = (new ItComDomainRestore(new ItComDomainRestoreData('example.com', report: $report)))->toXml();

        self::assertStringContainsString('<rgp:resReason lang="it">Errore</rgp:resReason>', $xml);
        self::assertStringContainsString('<rgp:statement lang="it">Uno</rgp:statement>', $xml);
        self::assertStringContainsString('<rgp:preData>a</rgp:preData>', $xml);
    }

    public function testInvalidReports(): void
    {
        $failures = 0;
        $now      = new \DateTimeImmutable();
        $invalid  = [
            static fn () => new RestoreReport(' ', 'b', $now, $now, 'r'),
            static fn () => new RestoreReport('a', 'b', $now, $now, 'r', []),
            static fn () => new RestoreReport('a', 'b', $now, $now, 'r', ['1', '2', '3']),
        ];
        foreach ($invalid as $build) {
            try {
                $build();
            } catch (\InvalidArgumentException) {
                $failures++;
            }
        }

        self::assertSame(3, $failures);
    }

    private function report(): RestoreReport
    {
        return new RestoreReport(
            preData:   'Before & after',
            postData:  'Post-restore registration data.',
            delTime:   new \DateTimeImmutable('2003-07-11T00:00:00+02:00'),
            resTime:   new \DateTimeImmutable('2003-07-20T22:00:00Z'),
            resReason: 'Registrant error.',
        );
    }
}
