<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Validator\Eurid;

use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\DomainUpdateData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainCreateData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainTransferData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainUpdateData;
use Eppresso\Enum\ContactType;
use Eppresso\Enum\DomainStatus;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Model\ContactReference;
use Eppresso\Model\HostAddress;
use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;
use Eppresso\Model\SecDns\DsData;
use Eppresso\Model\SecDns\KeyData;
use Eppresso\Model\SecDns\SecDnsUpdateData;
use Eppresso\Validator\Eurid\EuridDomainValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * EURid domain rules, Registration Guidelines Part 2 (June 2026), Table 35, §6.3, §6.5, §6.6.
 */
final class EuridDomainValidatorTest extends TestCase
{
    private const string KEY = 'AwEAAaPjgcfoxJ1C5lJu+S39YO8jQI7llpNtbcl9TpUW6y5WwSnRMgX4'
        . 'jVQ9OkD+aoee3QB3AHXLdufvem66fkxgM1c=';

    public function testValidKeysAreAccepted(): void
    {
        new EuridDomainCreateData(self::base(), keyData: [
            new KeyData(257, 3, 8, self::KEY),
            // Spaces and line breaks in a key are not significant.
            new KeyData(256, 3, 8, "AwEAAb3LKIHxMWmKRYXhi0Rl+x8dwmQbsr46ArbxgpPm1fPIyCgJrxGx\n"
                . ' NzmHsxDKjP9oU4j9jwXJ2GfVlSSj+TLx3lk='),
        ]);
        new EuridDomainUpdateData(
            new DomainUpdateData('example.eu'),
            secDns: new SecDnsUpdateData(removeAll: true),
        );

        $this->expectNotToPerformAssertions();
    }

    /**
     * @param array<string|Nameserver> $nameservers
     */
    private static function base(
        ?Period $period = null,
        array $nameservers = [],
        ?string $admin = null,
        ?string $tech = 'c2',
        ?string $billing = 'c3',
    ): DomainCreateData {
        return new DomainCreateData(
            name:           'example.eu',
            period:         $period ?? new Period(1),
            nameservers:    $nameservers,
            registrant:     'c1',
            adminContact:   $admin,
            techContact:    $tech,
            billingContact: $billing,
        );
    }

    /**
     * @return iterable<string, array{Period, bool}>
     */
    public static function periods(): iterable
    {
        yield '1 year' => [new Period(1), true];
        yield '10 years' => [new Period(10), true];
        yield '12 months' => [new Period(12, PeriodUnit::Month), true];
        yield '96 months' => [new Period(96, PeriodUnit::Month), true];
        yield '0 years' => [new Period(0), false];
        yield '11 years' => [new Period(11), false];
        yield '6 months' => [new Period(6, PeriodUnit::Month), false];
        yield '18 months' => [new Period(18, PeriodUnit::Month), false];
        yield '108 months' => [new Period(108, PeriodUnit::Month), false];
    }

    #[DataProvider('periods')]
    public function testPeriods(Period $period, bool $valid): void
    {
        if (!$valid) {
            $this->expectException(\InvalidArgumentException::class);
            $this->expectExceptionMessage('(2306)');
        }

        EuridDomainValidator::assertPeriod('domain renew', $period);
        self::assertTrue($valid);
    }

    public function testValidDomainsAreAccepted(): void
    {
        new EuridDomainCreateData(self::base(nameservers: [
            new Nameserver('ns1.example.eu', [new HostAddress('192.0.2.1')]),
            'ns.example.net',
        ]));
        new EuridDomainCreateData(self::base(tech: null), onsiteContacts: ['c4'], registrarReference: 'a+b-c/d_e');
        new EuridDomainUpdateData(
            new DomainUpdateData(
                'example.eu',
                addContacts: [new ContactReference('c5', ContactType::Tech)],
                remContacts: [new ContactReference('c2', ContactType::Tech)],
                newRegistrant: 'c6',
            ),
            newRegistrarReference: 'order-1',
        );

        $this->expectNotToPerformAssertions();
    }

    /**
     * @return iterable<string, array{\Closure(): mixed, string}>
     */
    public static function invalidDomains(): iterable
    {
        yield 'period' => [
            static fn () => new EuridDomainCreateData(self::base(new Period(13, PeriodUnit::Month))),
            'domain create: the period must be',
        ];
        yield 'admin contact' => [
            static fn () => new EuridDomainCreateData(self::base(admin: 'c9')),
            'there is no admin contact (2102)',
        ];
        yield 'no billing contact' => [
            static fn () => new EuridDomainCreateData(self::base(billing: null)),
            'a billing contact is required',
        ];
        yield 'neither tech nor on-site' => [
            static fn () => new EuridDomainCreateData(self::base(tech: null)),
            'a tech contact or an on-site contact is required',
        ];
        yield 'six on-site contacts' => [
            static fn () => new EuridDomainCreateData(self::base(), onsiteContacts: ['a', 'b', 'c', 'd', 'e', 'f']),
            'at most 5 on-site contacts',
        ];
        yield 'duplicate on-site contacts' => [
            static fn () => new EuridDomainCreateData(self::base(), onsiteContacts: ['c4', 'c4']),
            'duplicate on-site contacts',
        ];
        yield 'ten nsgroups' => [
            static fn () => new EuridDomainCreateData(self::base(), nsgroups: array_map('strval', range(1, 10))),
            'at most 9 name server groups',
        ];
        yield 'duplicate nsgroups' => [
            static fn () => new EuridDomainCreateData(self::base(), nsgroups: ['g', 'g']),
            'duplicate name server groups',
        ];
        yield 'ten name servers' => [
            static fn () => new EuridDomainCreateData(self::base(nameservers: array_map(
                static fn (int $i): string => sprintf('ns%d.example.net', $i),
                range(1, 10),
            ))),
            'at most 9 name servers',
        ];
        yield '37 glue records' => [
            static fn () => new EuridDomainCreateData(self::base(nameservers: [new Nameserver(
                'ns1.example.eu',
                array_map(static fn (int $i): HostAddress => new HostAddress('192.0.2.' . $i), range(1, 37)),
            )])),
            'at most 36 glue records',
        ];
        yield 'registrar reference with a space' => [
            static fn () => new EuridDomainCreateData(self::base(), registrarReference: 'order 1'),
            'registrar reference "order 1"',
        ];
        yield 'update of a status' => [
            static fn () => new EuridDomainUpdateData(
                new DomainUpdateData('example.eu', addStatuses: [DomainStatus::ClientHold]),
            ),
            'statuses cannot be updated (2102)',
        ];
        yield 'update of the authInfo' => [
            static fn () => new EuridDomainUpdateData(new DomainUpdateData('example.eu', newAuthInfo: 'x')),
            'authInfo is not used',
        ];
        yield 'update of an admin contact' => [
            static fn () => new EuridDomainUpdateData(new DomainUpdateData(
                'example.eu',
                addContacts: [new ContactReference('c9', ContactType::Admin)],
            )),
            'only tech contacts can be added or removed, "admin" given',
        ];
        yield 'update of the billing contact' => [
            static fn () => new EuridDomainUpdateData(new DomainUpdateData(
                'example.eu',
                remContacts: [new ContactReference('c3', ContactType::Billing)],
            )),
            '"billing" given',
        ];
        yield 'key with flags 1' => [
            static fn () => new EuridDomainCreateData(self::base(), keyData: [new KeyData(1, 3, 8, self::KEY)]),
            'flags must be 256 (ZSK) or 257 (KSK)',
        ];
        yield 'key with protocol 4' => [
            static fn () => new EuridDomainCreateData(self::base(), keyData: [new KeyData(257, 4, 8, self::KEY)]),
            'protocol must be 3',
        ];
        yield 'key with algorithm 12' => [
            static fn () => new EuridDomainCreateData(self::base(), keyData: [new KeyData(257, 3, 12, self::KEY)]),
            'algorithm 12 is not accepted',
        ];
        yield 'key not in base64' => [
            static fn () => new EuridDomainCreateData(self::base(), keyData: [new KeyData(257, 3, 8, 'not base64!')]),
            'must be base64',
        ];
        yield 'five keys' => [
            static fn () => new EuridDomainCreateData(self::base(), keyData: array_map(
                static fn (int $i): KeyData => new KeyData(257, 3, 8, base64_encode('key' . $i)),
                range(1, 5),
            )),
            'at most 4 DNSSEC keys',
        ];
        yield 'the same key twice' => [
            static fn () => new EuridDomainCreateData(self::base(), keyData: [
                new KeyData(257, 3, 8, self::KEY),
                new KeyData(257, 3, 8, self::KEY),
            ]),
            'listed twice',
        ];
        yield 'keys and a key group' => [
            static fn () => new EuridDomainCreateData(
                self::base(),
                keygroup: 'kg',
                keyData: [new KeyData(257, 3, 8, self::KEY)],
            ),
            'either DNSSEC keys or a key group',
        ];
        yield 'update with DS records' => [
            static fn () => new EuridDomainUpdateData(
                new DomainUpdateData('example.eu'),
                secDns: new SecDnsUpdateData(addDsData: [new DsData(1, 8, 2, str_repeat('A', 64))]),
            ),
            'only the Key Data Interface',
        ];
        yield 'update with maxSigLife' => [
            static fn () => new EuridDomainUpdateData(
                new DomainUpdateData('example.eu'),
                secDns: new SecDnsUpdateData(removeAll: true, maxSigLife: 3600),
            ),
            'maxSigLife is not supported',
        ];
        yield 'update adding keys and a key group' => [
            static fn () => new EuridDomainUpdateData(
                new DomainUpdateData('example.eu'),
                addKeygroup: 'kg',
                secDns: new SecDnsUpdateData(addKeyData: [new KeyData(257, 3, 8, self::KEY)]),
            ),
            'either DNSSEC keys or a key group',
        ];
        yield 'transfer with keys and a key group' => [
            static fn () => EuridDomainTransferData::request(
                'example.eu',
                'XXXX-1',
                'c1',
                'c2',
                ['c3'],
                keygroup: 'kg',
                keyData: [new KeyData(257, 3, 8, self::KEY)],
            ),
            'either DNSSEC keys or a key group',
        ];
        yield 'update with an invalid registrar reference' => [
            static fn () => new EuridDomainUpdateData(
                new DomainUpdateData('example.eu'),
                newRegistrarReference: 'ordine-città',
            ),
            'domain update: the registrar reference',
        ];
    }

    /**
     * @param \Closure(): mixed $build
     */
    #[DataProvider('invalidDomains')]
    public function testInvalidDomainsAreRejected(\Closure $build, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $build();
    }
}
