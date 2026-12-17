<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\It;

use Eppresso\Command\Domain\Dto\It\ItDomainUpdateData;
use Eppresso\Command\It\ItDomainUpdate;
use Eppresso\Enum\DomainStatus;
use Eppresso\Enum\HostAddressType;
use Eppresso\Enum\It\ItDomainUpdateOperation;
use Eppresso\Model\HostAddress;
use Eppresso\Model\Nameserver;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Registro.it domain update, Technical Guidelines v4.0 §3.2.2 and §3.3.
 */
final class ItDomainUpdateTest extends TestCase
{
    private static function xpath(ItDomainUpdateData $data): \DOMXPath
    {
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML((new ItDomainUpdate($data))->toXml()));
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('domain', RfcNamespaces::DOMAIN);

        return $xpath;
    }

    public function testEachOperationHasItsOwnConstructor(): void
    {
        self::assertSame(
            ItDomainUpdateOperation::Nameservers,
            ItDomainUpdateData::nameservers('esempio.it', add: ['ns1.example.net'])->operation,
        );
        self::assertSame(
            ItDomainUpdateOperation::Statuses,
            ItDomainUpdateData::statuses('esempio.it', add: [DomainStatus::ClientHold])->operation,
        );
        self::assertSame(
            ItDomainUpdateOperation::Registrant,
            ItDomainUpdateData::registrant('esempio.it', 'mr002', 'NEW2BARfoo')->operation,
        );
        self::assertSame(
            ItDomainUpdateOperation::AuthInfo,
            ItDomainUpdateData::authInfo('esempio.it', 'NEW2BARfoo')->operation,
        );
        self::assertSame(ItDomainUpdateOperation::Restore, ItDomainUpdateData::restore('esempio.it')->operation);
    }

    public function testTheDataCannotBeBuiltWithoutANamedConstructor(): void
    {
        self::assertTrue((new \ReflectionMethod(ItDomainUpdateData::class, '__construct'))->isPrivate());
    }

    public function testNameserversAreAlwaysHostAttrWithGlueOnlyInAdd(): void
    {
        $xpath = self::xpath(ItDomainUpdateData::nameservers(
            'esempio.it',
            add: [
                new Nameserver('ns3.esempio.it', [
                    new HostAddress('192.0.2.3', HostAddressType::V4),
                    new HostAddress('2001:db8::3', HostAddressType::V6),
                ]),
                'ns.example.net',
            ],
            remove: ['ns3.esempio.it', 'ns1.example.net'],
        ));

        self::assertSame(0.0, $xpath->evaluate('count(//domain:hostObj)'));
        self::assertSame(2.0, $xpath->evaluate('count(//domain:add/domain:ns/domain:hostAttr)'));
        self::assertSame(2.0, $xpath->evaluate('count(//domain:add//domain:hostAddr)'));
        self::assertSame('v6', $xpath->evaluate('string(//domain:add//domain:hostAddr[2]/@ip)'));
        self::assertSame(2.0, $xpath->evaluate('count(//domain:rem/domain:ns/domain:hostAttr)'));
        self::assertSame(0.0, $xpath->evaluate('count(//domain:rem//domain:hostAddr)'));
        self::assertSame(0.0, $xpath->evaluate('count(//domain:chg)'));
    }

    public function testStatusesWithAuthInfo(): void
    {
        $xpath = self::xpath(ItDomainUpdateData::statuses(
            'esempio.it',
            add: [DomainStatus::ClientHold],
            remove: [DomainStatus::ClientDeleteProhibited],
            newAuthInfo: 'NEW2BARfoo',
        ));

        self::assertSame('clientHold', $xpath->evaluate('string(//domain:add/domain:status/@s)'));
        self::assertSame('clientDeleteProhibited', $xpath->evaluate('string(//domain:rem/domain:status/@s)'));
        self::assertSame('NEW2BARfoo', $xpath->evaluate('string(//domain:chg/domain:authInfo/domain:pw)'));
        self::assertSame(0.0, $xpath->evaluate('count(//domain:chg/domain:registrant)'));
    }

    public function testRestoreIsAnEmptyChgWithRgpRestore(): void
    {
        $data = ItDomainUpdateData::restore('esempio.it');
        $xml  = (new ItDomainUpdate($data))->toXml();

        self::assertSame(ItDomainUpdateOperation::Restore, $data->operation);
        self::assertStringContainsString('<domain:chg/>', $xml);
        self::assertStringContainsString('<rgp:restore op="request"/>', $xml);
        self::assertStringNotContainsString('<domain:add', $xml);
    }

    public function testRestoreWithAuthInfo(): void
    {
        $xpath = self::xpath(ItDomainUpdateData::restore('esempio.it', 'NEW2BARfoo'));

        self::assertSame('NEW2BARfoo', $xpath->evaluate('string(//domain:chg/domain:authInfo/domain:pw)'));
    }

    public function testAuthInfoAlone(): void
    {
        $xpath = self::xpath(ItDomainUpdateData::authInfo('esempio.it', 'NEW2BARfoo'));

        self::assertSame(0.0, $xpath->evaluate('count(//domain:add | //domain:rem)'));
        self::assertSame('NEW2BARfoo', $xpath->evaluate('string(//domain:chg/domain:authInfo/domain:pw)'));
    }

    /**
     * @return iterable<string, array{\Closure(): ItDomainUpdateData, string}>
     */
    public static function invalidUpdates(): iterable
    {
        yield 'no name servers' => [static fn () => ItDomainUpdateData::nameservers('esempio.it'), 'no name server'];
        yield 'seven name servers' => [
            static fn () => ItDomainUpdateData::nameservers(
                'esempio.it',
                add: array_map(static fn (int $i) => 'ns' . $i . '.example.net', range(1, 7)),
            ),
            'at most 6',
        ];
        yield 'subordinate without glue' => [
            static fn () => ItDomainUpdateData::nameservers('esempio.it', add: ['ns1.esempio.it']),
            'needs one IPv4 address',
        ];
        yield 'glue on an external host' => [
            static fn () => ItDomainUpdateData::nameservers(
                'esempio.it',
                add: [new Nameserver('ns1.example.net', [new HostAddress('192.0.2.1')])],
            ),
            'not subordinate',
        ];
        yield 'duplicate host to remove' => [
            static fn () => ItDomainUpdateData::nameservers(
                'esempio.it',
                remove: ['ns1.example.net', 'NS1.example.net'],
            ),
            'listed twice',
        ];
        yield 'no statuses' => [static fn () => ItDomainUpdateData::statuses('esempio.it'), 'no status'];
        yield 'server status' => [
            static fn () => ItDomainUpdateData::statuses('esempio.it', add: [DomainStatus::ServerHold]),
            'not serverHold',
        ];
        yield 'clientRenewProhibited' => [
            static fn () => ItDomainUpdateData::statuses('esempio.it', add: [DomainStatus::ClientRenewProhibited]),
            'not clientRenewProhibited',
        ];
        yield 'duplicate status' => [
            static fn () => ItDomainUpdateData::statuses(
                'esempio.it',
                add: [DomainStatus::ClientHold],
                remove: [DomainStatus::ClientHold],
            ),
            'listed twice',
        ];
        yield 'empty Registrant' => [
            static fn () => ItDomainUpdateData::registrant('esempio.it', ' ', 'NEW2BARfoo'),
            'Registrant ID is empty',
        ];
        yield 'short authInfo with the Registrant' => [
            static fn () => ItDomainUpdateData::registrant('esempio.it', 'mr002', 'short'),
            'authInfo of 8 to 32 characters',
        ];
        yield 'long authInfo' => [
            static fn () => ItDomainUpdateData::authInfo('esempio.it', str_repeat('a', 33)),
            'authInfo of 8 to 32 characters',
        ];
        yield 'short authInfo with name servers' => [
            static fn () => ItDomainUpdateData::nameservers(
                'esempio.it',
                add: ['ns1.example.net'],
                newAuthInfo: 'short',
            ),
            'authInfo of 8 to 32 characters',
        ];
    }

    /**
     * @param \Closure(): ItDomainUpdateData $build
     */
    #[DataProvider('invalidUpdates')]
    public function testRulesOfSectionsThreeTwoTwoOneAndThreeThreeOne(\Closure $build, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $build();
    }

    public function testIsNotRetrySafe(): void
    {
        $command = new ItDomainUpdate(ItDomainUpdateData::authInfo('esempio.it', 'NEW2BARfoo'));

        self::assertFalse($command->isRetrySafe());
    }
}
