<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\It;

use Eppresso\Client\Profile\RegistroItProfile;
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\It\ItDomainCreateData;
use Eppresso\Command\Domain\Dto\It\ItDomainUpdateData;
use Eppresso\Command\It\ItDomainCreate;
use Eppresso\Command\It\ItDomainUpdate;
use Eppresso\Enum\It\ItDomainUpdateOperation;
use Eppresso\Model\Period;
use Eppresso\Model\SecDns\DsData;
use Eppresso\Model\SecDns\KeyData;
use Eppresso\Model\SecDns\SecDnsUpdateData;
use Eppresso\Xml\Namespace\ItNamespaces;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Registro.it DNSSEC, Technical Guidelines v4.0 chapter 5.
 */
final class ItDnssecTest extends TestCase
{
    private const string SHA1   = '4347d0f8ba661234a8eadc005e2e1d1b646c9682';
    private const string SHA256 = 'E9B696C3AC8644735BF0A6409BE6D77BBFB4142D667E0EB0D41AD75BCC9D0D43';

    private static function create(?DsData $ds): ItDomainCreate
    {
        return new ItDomainCreate(new ItDomainCreateData(
            new DomainCreateData('esempio.it', new Period(1), ['x.dns.it', 'y.dns.it'], 'mm001', authInfo: '22fooBAR'),
            $ds,
        ));
    }

    public function testCreateWithoutDsHasNoExtension(): void
    {
        self::assertStringNotContainsString('<extension', self::create(null)->toXml());
    }

    public function testCreateWithDs(): void
    {
        $xml = self::create(new DsData(12345, 3, 1, self::SHA1))->toXml();

        self::assertStringContainsString('<secDNS:create', $xml);
        self::assertStringContainsString('<secDNS:keyTag>12345</secDNS:keyTag>', $xml);
        self::assertStringNotContainsString('maxSigLife', $xml);
    }

    /**
     * @return iterable<string, array{DsData, string}>
     */
    public static function invalidDsRecords(): iterable
    {
        yield 'key tag above 65535' => [new DsData(65536, 3, 1, self::SHA1), 'key tag must be 0-65535'];
        yield 'negative key tag' => [new DsData(-1, 3, 1, self::SHA1), 'key tag must be 0-65535'];
        yield 'algorithm 15 (not in §5.1)' => [new DsData(1, 15, 2, self::SHA256), 'algorithm 15 is not accepted'];
        yield 'algorithm 1' => [new DsData(1, 1, 1, self::SHA1), 'algorithm 1 is not accepted'];
        yield 'digest type 5' => [new DsData(1, 8, 5, self::SHA256), 'digest type 5 is not accepted'];
        yield 'SHA-256 digest with SHA-1 length' => [new DsData(1, 8, 2, self::SHA1), '64 hexadecimal digits'];
        yield 'SHA-1 digest with SHA-256 length' => [new DsData(1, 8, 1, self::SHA256), '40 hexadecimal digits'];
        yield 'non-hex digest' => [new DsData(1, 8, 1, str_repeat('g', 40)), '40 hexadecimal digits'];
        yield 'SHA-384 digest too short' => [new DsData(1, 14, 4, self::SHA256), '96 hexadecimal digits'];
    }

    #[DataProvider('invalidDsRecords')]
    public function testDsRulesOfSectionFiveEleven(DsData $ds, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        self::create($ds);
    }

    public function testEveryAcceptedAlgorithmAndDigestType(): void
    {
        foreach ([3, 5, 6, 7, 8, 10, 12, 13, 14] as $alg) {
            foreach ([1 => 40, 2 => 64, 3 => 64, 4 => 96] as $type => $length) {
                self::create(new DsData(1, $alg, $type, str_repeat('aB', $length / 2)));
            }
        }
        $this->addToAssertionCount(1);
    }

    public function testDsRecordsUpdate(): void
    {
        $data = ItDomainUpdateData::dsRecords('esempio.it', new SecDnsUpdateData(removeAll: true), 'NEW2BARfoo');
        $xml  = (new ItDomainUpdate($data))->toXml();

        self::assertSame(ItDomainUpdateOperation::DsRecords, $data->operation);
        self::assertStringContainsString('<secDNS:all>true</secDNS:all>', $xml);
        self::assertStringContainsString('<domain:pw>NEW2BARfoo</domain:pw>', $xml);
        self::assertStringNotContainsString('<domain:add', $xml);
    }

    /**
     * @return iterable<string, array{SecDnsUpdateData, string}>
     */
    public static function invalidDsUpdates(): iterable
    {
        $ds = static fn (int $tag) => new DsData($tag, 8, 2, self::SHA256);

        yield 'three records to add' => [
            new SecDnsUpdateData(addDsData: [$ds(1), $ds(2), $ds(3)]),
            'at most 2 DS records',
        ];
        yield 'maxSigLife' => [new SecDnsUpdateData(addDsData: [$ds(1)], maxSigLife: 3600), 'maxSigLife'];
        yield 'duplicate record' => [new SecDnsUpdateData(addDsData: [$ds(1), $ds(1)]), 'listed twice'];
        yield 'keys (Key Data Interface)' => [
            new SecDnsUpdateData(addKeyData: [new KeyData(257, 3, 8, 'AwEAAQ==')]),
            'only DS records are accepted',
        ];
        yield 'DS record with its key' => [
            new SecDnsUpdateData(addDsData: [new DsData(1, 8, 2, self::SHA256, new KeyData(257, 3, 8, 'AwEAAQ=='))]),
            'keyData is not accepted',
        ];
        yield 'invalid record to remove' => [
            new SecDnsUpdateData(remDsData: [new DsData(1, 8, 2, self::SHA1)]),
            '64 hexadecimal digits',
        ];
    }

    #[DataProvider('invalidDsUpdates')]
    public function testDsUpdateRules(SecDnsUpdateData $ds, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        ItDomainUpdateData::dsRecords('esempio.it', $ds);
    }

    public function testNameserversAndDsRecordsAreOneOperation(): void
    {
        $data = ItDomainUpdateData::nameservers(
            'esempio.it',
            add: ['n.dns.it'],
            dsRecords: new SecDnsUpdateData(removeAll: true),
        );
        $xml = (new ItDomainUpdate($data))->toXml();

        self::assertSame(ItDomainUpdateOperation::Nameservers, $data->operation);
        self::assertStringContainsString('<domain:add', $xml);
        self::assertStringContainsString('<secDNS:update', $xml);
    }

    public function testLoginDeclaresTheDnssecNamespacesOnlyWhenAccredited(): void
    {
        $plain  = (new RegistroItProfile())->extensionUris();
        $signed = (new RegistroItProfile(dnssecAccredited: true))->extensionUris();

        self::assertNotContains(RfcNamespaces::SEC_DNS, $plain);
        self::assertNotContains(ItNamespaces::EXTSEC_DNS, $plain);
        self::assertSame([RfcNamespaces::SEC_DNS, ItNamespaces::EXTSEC_DNS], array_slice($signed, -2));
    }

    public function testDnssecCommandsAreRejectedWhenNotAccredited(): void
    {
        $profile = new RegistroItProfile();
        $profile->assertCommandAllowed(self::create(null));
        $profile->assertCommandAllowed(new ItDomainUpdate(ItDomainUpdateData::authInfo('esempio.it', 'NEW2BARfoo')));

        foreach (
            [
                self::create(new DsData(12345, 3, 1, self::SHA1)),
                new ItDomainUpdate(ItDomainUpdateData::dsRecords('esempio.it', new SecDnsUpdateData(removeAll: true))),
            ] as $command
        ) {
            try {
                $profile->assertCommandAllowed($command);
                self::fail('Expected the command to be rejected: ' . $command::class);
            } catch (\InvalidArgumentException $e) {
                self::assertStringContainsString('dnssecAccredited: true', $e->getMessage());
            }

            (new RegistroItProfile(dnssecAccredited: true))->assertCommandAllowed($command);
        }
    }
}
