<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\It;

use Eppresso\Enum\DomainStatus;
use Eppresso\Response\It\ItDomainUpdateResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class ItDomainUpdateResponseTest extends TestCase
{
    private static function parse(string $fixture): ItDomainUpdateResponse
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/' . $fixture);
        self::assertIsString($xml);

        return ItDomainUpdateResponse::fromXmlParser(new XmlParser($xml));
    }

    public function testNameserverChangeLeavesTheDomainInPendingUpdate(): void
    {
        $response = self::parse('it/domain-update-pendingupdate-response.xml');

        self::assertSame(1000, $response->resultCode);
        self::assertSame('pendingUpdate', $response->targetStatus?->compound());
        self::assertTrue($response->targetStatus->has(DomainStatus::PendingUpdate));
    }

    public function testClientHold(): void
    {
        self::assertSame(
            'inactive/clientHold',
            self::parse('it/domain-update-clienthold-response.xml')->targetStatus?->compound(),
        );
    }

    public function testRestoreBringsTheDomainBack(): void
    {
        self::assertSame('ok', self::parse('it/domain-update-restore-response.xml')->targetStatus?->compound());
    }

    public function testWithoutAStatusChangeThereIsNoTargetStatus(): void
    {
        self::assertNull(self::parse('rfc/domain-update-response.xml')->targetStatus);
    }
}
