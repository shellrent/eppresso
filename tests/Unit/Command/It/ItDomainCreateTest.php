<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\It;

use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\It\ItDomainCreateData;
use Eppresso\Command\It\ItDomainCreate;
use Eppresso\Enum\HostAddressType;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Model\HostAddress;
use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ItDomainCreateTest extends TestCase
{
    /**
     * @param array<string|Nameserver> $nameservers
     */
    private function makeBase(
        array $nameservers = ['ns1.example.net', 'ns2.example.net'],
        ?string $adminContact = null,
        ?string $techContact = null,
        ?string $billingContact = null,
        string $authInfo = 'SecurePass123!',
    ): DomainCreateData {
        return new DomainCreateData(
            name:           'esempio.it',
            period:         new Period(value: 1, unit: PeriodUnit::Year),
            nameservers:    $nameservers,
            registrant:     'ITC-REG-001',
            adminContact:   $adminContact,
            techContact:    $techContact,
            billingContact: $billingContact,
            authInfo:       $authInfo,
        );
    }

    public function testStringNameserversAreRenderedAsHostAttr(): void
    {
        $command = new ItDomainCreate(new ItDomainCreateData($this->makeBase()));
        $xml     = $command->toXml();

        self::assertStringContainsString('domain:hostAttr', $xml);
        self::assertStringContainsString('domain:hostName', $xml);
        self::assertStringContainsString('ns1.example.net', $xml);
        self::assertStringNotContainsString('domain:hostObj', $xml);
    }

    public function testNameserverObjectsIncludeGlueAddresses(): void
    {
        $command = new ItDomainCreate(new ItDomainCreateData($this->makeBase(nameservers: [
            new Nameserver('ns1.esempio.it', [new HostAddress('192.0.2.1', HostAddressType::V4)]),
            new Nameserver('ns2.esempio.it', [new HostAddress('192.0.2.2', HostAddressType::V4)]),
        ])));
        $xml = $command->toXml();

        self::assertStringContainsString('domain:hostAddr ip="v4">192.0.2.1', $xml);
        self::assertStringContainsString('domain:hostAddr ip="v4">192.0.2.2', $xml);
    }

    /**
     * @return iterable<string, array{list<Nameserver>, string}>
     */
    public static function invalidNameservers(): iterable
    {
        $v4 = static fn (string $ip) => new HostAddress($ip, HostAddressType::V4);
        $v6 = static fn (string $ip) => new HostAddress($ip, HostAddressType::V6);

        yield 'subordinate without glue' => [
            [new Nameserver('ns1.esempio.it'), new Nameserver('ns2.example.net')],
            'needs one IPv4 address',
        ];
        yield 'subordinate with only IPv6' => [
            [new Nameserver('ns1.esempio.it', [$v6('2001:db8::1')]), new Nameserver('ns2.example.net')],
            'needs one IPv4 address',
        ];
        yield 'subordinate with two IPv4' => [
            [new Nameserver('ns1.esempio.it', [$v4('192.0.2.1'), $v4('192.0.2.2')]), new Nameserver('ns2.example.net')],
            '2 IPv4',
        ];
        yield 'glue on a host that is not subordinate' => [
            [new Nameserver('ns1.example.net', [$v4('192.0.2.1')]), new Nameserver('ns2.example.net')],
            'not subordinate',
        ];
        yield 'duplicate name' => [
            [new Nameserver('ns1.example.net'), new Nameserver('NS1.example.net.')],
            'listed twice',
        ];
        yield 'duplicate address' => [
            [
                new Nameserver('ns1.esempio.it', [$v4('192.0.2.1')]),
                new Nameserver('ns2.esempio.it', [$v4('192.0.2.1')]),
            ],
            'listed twice',
        ];
    }

    /**
     * @param list<Nameserver> $nameservers
     */
    #[DataProvider('invalidNameservers')]
    public function testNameserverRulesOfSectionSixElevenAreChecked(array $nameservers, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        new ItDomainCreate(new ItDomainCreateData($this->makeBase(nameservers: $nameservers)));
    }

    public function testSubordinateNameserverWithIpv4AndIpv6IsAccepted(): void
    {
        $xml = (new ItDomainCreate(new ItDomainCreateData($this->makeBase(nameservers: [
            new Nameserver('ns1.esempio.it', [
                new HostAddress('192.0.2.1', HostAddressType::V4),
                new HostAddress('2001:db8::1', HostAddressType::V6),
            ]),
            'ns2.example.net',
        ]))))->toXml();

        self::assertStringContainsString('<domain:hostAddr ip="v6">2001:db8::1</domain:hostAddr>', $xml);
    }

    public function testOnlyTheRegistrantIsSent(): void
    {
        $xml = (new ItDomainCreate(new ItDomainCreateData($this->makeBase())))->toXml();

        self::assertStringContainsString('<domain:registrant>ITC-REG-001</domain:registrant>', $xml);
        self::assertStringNotContainsString('domain:contact', $xml);
    }

    /**
     * @return iterable<string, array{?string, ?string, ?string}>
     */
    public static function otherContacts(): iterable
    {
        yield 'admin' => ['ITC-ADM-001', null, null];
        yield 'tech' => [null, 'ITC-TCH-001', null];
        yield 'billing' => [null, null, 'ITC-BIL-001'];
    }

    /**
     * Guidelines v4.0 removed admin and tech contacts (reason code 9089).
     */
    #[DataProvider('otherContacts')]
    public function testContactsOtherThanTheRegistrantAreRejected(?string $admin, ?string $tech, ?string $billing): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('reason code 9089');

        new ItDomainCreate(new ItDomainCreateData(
            $this->makeBase(adminContact: $admin, techContact: $tech, billingContact: $billing),
        ));
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function invalidNameserverCounts(): iterable
    {
        yield 'one' => [1];
        yield 'seven' => [7];
    }

    #[DataProvider('invalidNameserverCounts')]
    public function testTwoToSixNameserversAreRequired(int $count): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('requires 2 to 6 nameservers, %d given', $count));

        $nameservers = array_map(static fn (int $i): string => 'ns' . $i . '.example.net', range(1, $count));
        new ItDomainCreate(new ItDomainCreateData($this->makeBase(nameservers: $nameservers)));
    }

    public function testSixNameserversAreAccepted(): void
    {
        $nameservers = array_map(static fn (int $i): string => 'ns' . $i . '.example.net', range(1, 6));
        $xml = (new ItDomainCreate(new ItDomainCreateData($this->makeBase(nameservers: $nameservers))))->toXml();

        self::assertSame(6, substr_count($xml, '<domain:hostAttr>'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidAuthInfo(): iterable
    {
        yield 'missing' => [''];
        yield '7 characters' => ['Abc-123'];
        yield '33 characters' => [str_repeat('a', 33)];
        yield '33 multibyte characters' => [str_repeat('è', 33)];
    }

    #[DataProvider('invalidAuthInfo')]
    public function testAuthInfoOutsideEightToThirtyTwoCharactersThrows(string $authInfo): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('authInfo of 8 to 32 characters');

        new ItDomainCreate(new ItDomainCreateData($this->makeBase(authInfo: $authInfo)));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function validAuthInfo(): iterable
    {
        yield '8 characters' => ['Abc-1234'];
        yield '32 characters' => [str_repeat('a', 32)];
        // Length is counted in characters, not bytes: 8 emoji are 32 bytes.
        yield '8 multibyte characters' => [str_repeat('😀', 8)];
        yield '32 multibyte characters' => [str_repeat('è', 32)];
    }

    #[DataProvider('validAuthInfo')]
    public function testAuthInfoOfEightToThirtyTwoCharactersIsSent(string $authInfo): void
    {
        $xml = (new ItDomainCreate(new ItDomainCreateData($this->makeBase(authInfo: $authInfo))))->toXml();

        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($xml));
        self::assertSame($authInfo, $dom->getElementsByTagNameNS(RfcNamespaces::DOMAIN, 'pw')->item(0)?->textContent);
    }
}
