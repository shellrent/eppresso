<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Xsd;

use Eppresso\Client\Profile\EuridProfile;
use Eppresso\Client\Profile\RegistroItProfile;
use Eppresso\Command\CommandInterface;
use Eppresso\Command\Contact\ContactCheck;
use Eppresso\Command\Contact\ContactCreate;
use Eppresso\Command\Contact\ContactDelete;
use Eppresso\Command\Contact\ContactInfo;
use Eppresso\Command\Contact\ContactTransfer;
use Eppresso\Command\Contact\ContactUpdate;
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactCreateData;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactUpdateData;
use Eppresso\Command\Contact\Dto\It\ItContactCreateData;
use Eppresso\Command\Contact\Dto\It\ItContactUpdateData;
use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Command\Domain\DomainCreate;
use Eppresso\Command\Domain\DomainDelete;
use Eppresso\Command\Domain\DomainInfo;
use Eppresso\Command\Domain\DomainRenew;
use Eppresso\Command\Domain\DomainTransfer;
use Eppresso\Command\Domain\DomainUpdate;
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\DomainRenewData;
use Eppresso\Command\Domain\Dto\DomainTransferData;
use Eppresso\Command\Domain\Dto\DomainUpdateData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainCreateData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainDeleteData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainTransferData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainUpdateData;
use Eppresso\Command\Domain\Dto\It\ItDomainCreateData;
use Eppresso\Command\Domain\Dto\It\ItDomainTransferData;
use Eppresso\Command\Domain\Dto\It\ItDomainUpdateData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCheckData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCreateData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainRenewData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainRestoreData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainTransferData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainUpdateData;
use Eppresso\Command\Eurid\EuridContactCreate;
use Eppresso\Command\Eurid\EuridContactUpdate;
use Eppresso\Command\Eurid\EuridDnsQualityInfo;
use Eppresso\Command\Eurid\EuridDnssecEligibilityInfo;
use Eppresso\Command\Eurid\EuridDomainCreate;
use Eppresso\Command\Eurid\EuridDomainDelete;
use Eppresso\Command\Eurid\EuridDomainInfo;
use Eppresso\Command\Eurid\EuridDomainTransfer;
use Eppresso\Command\Eurid\EuridDomainUpdate;
use Eppresso\Command\Eurid\EuridKeygroupCheck;
use Eppresso\Command\Eurid\EuridKeygroupCreate;
use Eppresso\Command\Eurid\EuridKeygroupDelete;
use Eppresso\Command\Eurid\EuridKeygroupInfo;
use Eppresso\Command\Eurid\EuridKeygroupUpdate;
use Eppresso\Command\Eurid\EuridNsgroupCheck;
use Eppresso\Command\Eurid\EuridNsgroupCreate;
use Eppresso\Command\Eurid\EuridNsgroupDelete;
use Eppresso\Command\Eurid\EuridNsgroupInfo;
use Eppresso\Command\Eurid\EuridNsgroupUpdate;
use Eppresso\Command\Eurid\EuridRegistrarFinanceInfo;
use Eppresso\Command\Eurid\EuridRegistrarHitPointsInfo;
use Eppresso\Command\Eurid\EuridRegistrationLimitInfo;
use Eppresso\Command\Extension\FeeCheckExtension;
use Eppresso\Command\Extension\FeeExtension;
use Eppresso\Command\Extension\LaunchExtension;
use Eppresso\Command\Extension\RgpRestoreExtension;
use Eppresso\Command\Extension\SecDnsExtension;
use Eppresso\Command\Host\Dto\HostCreateData;
use Eppresso\Command\Host\Dto\HostUpdateData;
use Eppresso\Command\Host\HostCheck;
use Eppresso\Command\Host\HostCreate;
use Eppresso\Command\Host\HostDelete;
use Eppresso\Command\Host\HostInfo;
use Eppresso\Command\Host\HostUpdate;
use Eppresso\Command\It\ItContactCreate;
use Eppresso\Command\It\ItContactUpdate;
use Eppresso\Command\It\ItDomainCreate;
use Eppresso\Command\It\ItDomainInfo;
use Eppresso\Command\It\ItDomainTransfer;
use Eppresso\Command\It\ItDomainUpdate;
use Eppresso\Command\ItCom\ItComDomainCheck;
use Eppresso\Command\ItCom\ItComDomainCreate;
use Eppresso\Command\ItCom\ItComDomainDelete;
use Eppresso\Command\ItCom\ItComDomainInfo;
use Eppresso\Command\ItCom\ItComDomainRenew;
use Eppresso\Command\ItCom\ItComDomainRestore;
use Eppresso\Command\ItCom\ItComDomainTransfer;
use Eppresso\Command\ItCom\ItComDomainUpdate;
use Eppresso\Command\Session\Dto\LoginData;
use Eppresso\Command\Session\Hello;
use Eppresso\Command\Session\Login;
use Eppresso\Command\Session\Logout;
use Eppresso\Command\Session\Poll;
use Eppresso\Enum\ContactStatus;
use Eppresso\Enum\ContactType;
use Eppresso\Enum\DomainInfoHosts;
use Eppresso\Enum\DomainStatus;
use Eppresso\Enum\Eurid\EuridContactType;
use Eppresso\Enum\Eurid\EuridTransferCodeAction;
use Eppresso\Enum\FeeCommandName;
use Eppresso\Enum\HostAddressType;
use Eppresso\Enum\HostStatus;
use Eppresso\Enum\It\EntityType;
use Eppresso\Enum\Launch\LaunchObjectType;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Enum\PollOp;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Enum\TransferOp;
use Eppresso\Model\Address;
use Eppresso\Model\ContactReference;
use Eppresso\Model\Disclose;
use Eppresso\Model\Fee\FeeCharge;
use Eppresso\Model\Fee\FeeCheckCommand;
use Eppresso\Model\HostAddress;
use Eppresso\Model\It\ItRegistrantData;
use Eppresso\Model\Launch\LaunchApplication;
use Eppresso\Model\Launch\LaunchCheck;
use Eppresso\Model\Launch\LaunchCreate;
use Eppresso\Model\Launch\LaunchInfo;
use Eppresso\Model\Launch\LaunchNotice;
use Eppresso\Model\Launch\LaunchPhase;
use Eppresso\Model\LoginSec\LoginSecUserAgent;
use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;
use Eppresso\Model\Rgp\RestoreReport;
use Eppresso\Model\SecDns\DsData;
use Eppresso\Model\SecDns\KeyData;
use Eppresso\Model\SecDns\SecDnsData;
use Eppresso\Model\SecDns\SecDnsUpdateData;
use Eppresso\Response\ResponseInterface;
use Eppresso\Tests\Support\Xsd\AssertsEppXml;
use Eppresso\Tests\Support\Xsd\EppSchema;
use Eppresso\Xml\Namespace\ItNamespaces;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every command must generate a request that is valid against the schemas of its registry.
 *
 * When a request fixture exists, the generated XML must also match it (exclusive C14N,
 * clTRID excluded), so the fixtures document what the client actually sends.
 */
final class RequestSchemaTest extends TestCase
{
    use AssertsEppXml;

    private const string RFC = __DIR__ . '/../../fixtures/xml/rfc/';
    private const string IT  = __DIR__ . '/../../fixtures/xml/it/';
    private const string EU  = __DIR__ . '/../../fixtures/xml/eurid/';
    private const string ITCOM = __DIR__ . '/../../fixtures/xml/it-com/';

    /**
     * Requests that reproduce official registry examples outside the RFC schemas: the schema
     * error each one is expected to have, and nothing else.
     */
    private const array REGISTRY_DEVIATIONS = [
        // The .it.com contact IDs are longer than the 16 characters of RFC 5730 (manual v1.9 §25).
        '.it.com sunrise create (§25)' => "registrant': [facet 'maxLength']",
        '.it.com claims create (§25)'  => "registrant': [facet 'maxLength']",
        '.it.com contact check (§7)'   => "id': [facet 'maxLength']",
        '.it.com contact info (§13)'   => "id': [facet 'maxLength']",
    ];

    /** Keys of the official EURid examples domain-update03 and domain-update07. */
    private const string EU_ZSK_5 = 'AwEAAaW+suUu87YF+Hm3gHqyjvQbSSf8JxcP9+pWZGpqQtE1ZXJT9yIg'
        . 'i8hNM0mO7eIGjlHA9cXf/z5HESEA/vHx9F/HsnX7qsXd7dRfsd88VKo4'
        . 'EkB0rPGK4jvw9BskJDioFZUXKPrmLXA/N01FKRZ5MWe5pUgNXnKa0yen TQgN5Paf';
    private const string EU_KSK_5 = 'AwEAAe+ltJnnq/M0ulKegvvrXPrMjEomU0h3n6Wiz/1Is4yAP7rHm/xh'
        . 'dNGjCbEq0tU+06cOzwPx+F8sJnEiRRu8hGgUu3BND0fu7RPQ9DQE0Wgu'
        . '6iHO0QB5g6iRpES0uYhzPpu7VVP8ln5nanKbl/wlWwOGZyd7ZebG9CH2 RK5PAFtF';
    private const string EU_KSK_5_OLD = 'AwEAAc8mj6eqspwxX/E+OVoA/+MTawDce72K8UOgFmDAvilVqWKsXv9a'
        . '6HQVPW/feDGHQ3cvGAisb1tv4/DFJBqWniLVr77S20JhhpB+MtuJkKSmb59basCItUo/B9MohZ4hFWsgWtL8'
        . 'HnIuJq1jMwXzmAO236EsUjXVzAdxhqsVX7v1';

    /** Keys of the official EURid examples keygroup-create02, keygroup-create04 and keygroup-update02. */
    private const string KG_ZSK_7 = 'AwEAAcTnEOkfH1FsT9EI2BmjMB83uDWXpSp57YHa0v6Xg60Usm3Y2Fct1emy+h0+'
        . 'uDstyUl5eILy9eO2eI67m5r0Lck=';
    private const string KG_KSK_13 = 'Y6Gs0nmFzV2jeAFX99PfCkRhtEXnL5QEpLIRXxZeSFninICveFYovQzO1KoRSkmDq/'
        . 'B/QsH7JfQ2fL6bfxIzUg==';
    private const string KG_KSK_14 = 'IL8fSAYSEGhdGHmNltFIAPu5Oji+yVpucJS2eYmcBhlmRTZTx/G2rLpO9iD1WGRfBDW6a5pI9lZrEly+'
        . '08vDp8YW7+uX7a0e4SWSbWI5FTRKn0zpeh30CAajo68Z50Q4';
    private const string KG_ZSK_15 = 'zPnZ/QwEe7S8C5SPz2OfS5RR40ATk2/rYnE9xHIEijs=';
    private const string KG_KSK_16 = '3kgROaDjrh0H2iuixWBrc8g2EpBBLCdGzHmn+G2MpTPhpj/OiBVHHSfPodx1FYYUcJKm1MDpJtIA';
    private const string KG_KSK_7 = 'AwEAAdh21zNRamggWyrRfZ6jwwvoCS7CF8XKS3tKiPciklINgTRbY2/RYvquSASwVXUnnFi+'
        . 'f0NnjDx2R0y6YitrwcDMdCWDf3WhlnRvDxAet4weU4PZqXhaF2gGAXZqchPTfHAeBC0E6ZfI0LUnMKLfDyIkAa2GVc6M6AkNSyRBOV/P';

    /** Keys of the official EURid examples domain-create04 and domain-transfer06. */
    private const string EU_KSK_7 = 'AwEAAaPjgcfoxJ1C5lJu+S39YO8jQI7llpNtbcl9TpUW6y5WwSnRMgX4'
        . 'jVQ9OkD+aoee3QB3AHXLdufvem66fkxgM1c=';
    private const string EU_ZSK_7 = 'AwEAAb3LKIHxMWmKRYXhi0Rl+x8dwmQbsr46ArbxgpPm1fPIyCgJrxGx'
        . 'NzmHsxDKjP9oU4j9jwXJ2GfVlSSj+TLx3lk=';

    /**
     * @return iterable<string, array{EppSchema, \Closure(): (CommandInterface<ResponseInterface>|Hello), ?string}>
     */
    public static function requests(): iterable
    {
        // Session
        yield 'hello' => [EppSchema::Rfc, static fn () => new Hello(), null];
        yield 'login' => [
            EppSchema::Rfc,
            static fn () => new Login(new LoginData('ClientX', 'foo-BAR2')),
            self::RFC . 'login-request.xml',
        ];
        yield 'login with extensions' => [
            EppSchema::Rfc,
            static fn () => new Login(new LoginData(
                'ClientX',
                'foo-BAR2',
                extURIs: [RfcNamespaces::SEC_DNS, ItNamespaces::EXTDOM],
            )),
            self::RFC . 'login-request-with-extensions.xml',
        ];
        yield '.it login of a DNSSEC-accredited Registrar (§7.1.2)' => [
            EppSchema::RegistroIt,
            static fn () => new Login(new LoginData(
                'DEMO-REG',
                '14nov07',
                objURIs: (new RegistroItProfile(dnssecAccredited: true))->objectUris(),
                extURIs: (new RegistroItProfile(dnssecAccredited: true))->extensionUris(),
            )),
            self::IT . 'login-dnssec-request.xml',
        ];
        yield 'EURid login with every service of the greeting (login02)' => [
            EppSchema::Eurid,
            static fn () => new Login(new LoginData(
                't000001',
                'Pass123!',
                objURIs: (new EuridProfile())->objectUris(),
                extURIs: (new EuridProfile())->extensionUris(),
            )),
            self::EU . 'login-request.xml',
        ];
        yield 'login with loginSec password and user agent (RFC 8807 §4.1)' => [
            EppSchema::Rfc,
            static fn () => new Login(new LoginData(
                'ClientX',
                'this is a long password',
                objURIs:   array_map(static fn (int $i): string => 'urn:ietf:params:xml:ns:obj' . $i, [1, 2, 3]),
                extURIs:   [RfcNamespaces::LOGIN_SEC],
                loginSec:  true,
                userAgent: new LoginSecUserAgent('EPP SDK 1.0.0', 'Vendor Java 11.0.6', 'x86_64 Mac OS X 10.15.2'),
            )),
            self::RFC . 'login-loginsec-request.xml',
        ];
        yield '.it.com login with the API key in loginSec (§2)' => [
            EppSchema::Rfc,
            static fn () => new Login(new LoginData(
                'epp@it.com',
                '0123456789abcdef0123456789abcdef',
                extURIs:  [RfcNamespaces::LOGIN_SEC],
                loginSec: true,
            )),
            self::ITCOM . 'login-loginsec-request.xml',
        ];
        yield 'login with loginSec new password' => [
            EppSchema::Rfc,
            static fn () => new Login(new LoginData(
                'ClientX',
                'this is a long password',
                newPw:    'new password that is still long',
                extURIs:  [RfcNamespaces::LOGIN_SEC],
                loginSec: true,
            )),
            null,
        ];
        yield 'login with new password' => [
            EppSchema::Rfc,
            static fn () => new Login(new LoginData('ClientX', 'foo-BAR2', newPw: 'bar-FOO2')),
            null,
        ];
        yield 'logout' => [EppSchema::Rfc, static fn () => new Logout(), self::RFC . 'logout-request.xml'];
        yield 'poll req' => [EppSchema::Rfc, static fn () => new Poll(PollOp::Req), self::RFC . 'poll-req-request.xml'];
        yield 'poll ack' => [
            EppSchema::Rfc,
            static fn () => new Poll(PollOp::Ack, '12345'),
            self::RFC . 'poll-ack-request.xml',
        ];

        // Domain
        yield 'domain check' => [
            EppSchema::Rfc,
            static fn () => new DomainCheck(['example.com', 'example.net', 'example.org']),
            self::RFC . 'domain-check-request.xml',
        ];
        yield 'domain info' => [
            EppSchema::Rfc,
            static fn () => new DomainInfo('example.com'),
            self::RFC . 'domain-info-request.xml',
        ];
        yield 'domain info with authInfo' => [
            EppSchema::Rfc,
            static fn () => new DomainInfo('example.com', '2fooBAR', 'JD1234-REP'),
            null,
        ];
        yield 'domain create' => [
            EppSchema::Rfc,
            static fn () => new DomainCreate(self::domainCreateData()),
            self::RFC . 'domain-create-request.xml',
        ];
        yield 'domain create with glue' => [
            EppSchema::Rfc,
            static fn () => new DomainCreate(new DomainCreateData(
                name: 'example.com',
                period: new Period(1),
                nameservers: [
                    new Nameserver('ns1.example.com', [
                        new HostAddress('192.0.2.1'),
                        new HostAddress('2001:db8::1', HostAddressType::V6),
                    ]),
                    new Nameserver('ns2.example.net'),
                ],
                registrant: 'jd1234',
                adminContact: 'sh8013',
                techContact: 'sh8013',
                authInfo: '2fooBAR',
            )),
            self::RFC . 'domain-create-with-glue-request.xml',
        ];
        yield 'domain delete' => [
            EppSchema::Rfc,
            static fn () => new DomainDelete('example.com'),
            self::RFC . 'domain-delete-request.xml',
        ];
        yield 'domain renew' => [
            EppSchema::Rfc,
            static fn () => new DomainRenew(
                new DomainRenewData('example.com', new \DateTimeImmutable('2000-04-03'), new Period(5)),
            ),
            self::RFC . 'domain-renew-request.xml',
        ];
        yield 'domain transfer request' => [
            EppSchema::Rfc,
            static fn () => new DomainTransfer(
                new DomainTransferData('example.com', TransferOp::Request, new Period(1), '2fooBAR', 'JD1234-REP'),
            ),
            self::RFC . 'domain-transfer-request-request.xml',
        ];
        yield 'domain transfer query' => [
            EppSchema::Rfc,
            static fn () => new DomainTransfer(
                new DomainTransferData(
                    'example.com',
                    TransferOp::Query,
                    authInfo: '2fooBAR',
                    authInfoRoid: 'JD1234-REP',
                ),
            ),
            self::RFC . 'domain-transfer-query-request.xml',
        ];
        yield 'domain transfer approve' => [
            EppSchema::Rfc,
            static fn () => new DomainTransfer(new DomainTransferData('example.com', TransferOp::Approve)),
            null,
        ];
        yield 'domain update' => [
            EppSchema::Rfc,
            static fn () => new DomainUpdate(new DomainUpdateData(
                name: 'example.com',
                addNameservers: ['ns2.example.com'],
                addStatuses: [DomainStatus::ClientHold],
                addContacts: [new ContactReference('mak21', ContactType::Tech)],
                remNameservers: ['ns1.example.com'],
                remStatuses: [DomainStatus::ClientUpdateProhibited],
                remContacts: [new ContactReference('sh8013', ContactType::Tech)],
                newRegistrant: 'sh8013',
                newAuthInfo: '2BARfoo',
            )),
            self::RFC . 'domain-update-request-full.xml',
        ];
        yield 'domain update authInfo only' => [
            EppSchema::Rfc,
            static fn () => new DomainUpdate(new DomainUpdateData(name: 'example.com', newAuthInfo: 'newPassword')),
            self::RFC . 'domain-update-request-minimal.xml',
        ];

        // Contact
        yield 'contact check' => [
            EppSchema::Rfc,
            static fn () => new ContactCheck(['sh8013', 'sah8013', '8013sah']),
            self::RFC . 'contact-check-request.xml',
        ];
        yield 'contact info' => [
            EppSchema::Rfc,
            static fn () => new ContactInfo('sh8013', '2fooBAR'),
            self::RFC . 'contact-info-request.xml',
        ];
        yield 'contact create' => [
            EppSchema::Rfc,
            static fn () => new ContactCreate(new ContactCreateData(
                id: 'sh8013',
                postalInfo: [new PostalInfo(
                    PostalInfoType::Int,
                    'John Doe',
                    'Example Inc.',
                    new Address(['123 Example Dr.', 'Suite 100'], 'Dulles', 'VA', '20166-6503', 'US'),
                )],
                email: 'jdoe@example.com',
                voice: new Phone('+1.7035555555', '1234'),
                fax: new Phone('+1.7035555556'),
                authInfo: '2fooBAR',
            )),
            self::RFC . 'contact-create-request.xml',
        ];
        yield 'contact create with two postal infos' => [
            EppSchema::Rfc,
            static fn () => new ContactCreate(new ContactCreateData(
                id: 'sh8013',
                postalInfo: [
                    self::johnDoePostalInfo(),
                    new PostalInfo(
                        PostalInfoType::Loc,
                        'Mario Rossi',
                        'Esempio S.r.l.',
                        new Address(['Via Roma 1'], 'Roma', null, '00100', 'IT'),
                    ),
                ],
                email: 'jdoe@example.com',
                authInfo: '2fooBAR',
            )),
            self::RFC . 'contact-create-dual-postal-request.xml',
        ];
        yield 'contact create with disclose' => [
            EppSchema::Rfc,
            static fn () => new ContactCreate(new ContactCreateData(
                id: 'sh8013',
                postalInfo: [self::johnDoePostalInfo()],
                email: 'jdoe@example.com',
                voice: new Phone('+1.7035555555'),
                authInfo: '2fooBAR',
                disclose: new Disclose(flag: false, voice: true, email: true),
            )),
            self::RFC . 'contact-create-with-disclose-request.xml',
        ];
        yield 'contact delete' => [
            EppSchema::Rfc,
            static fn () => new ContactDelete('sh8013'),
            self::RFC . 'contact-delete-request.xml',
        ];
        yield 'contact update' => [
            EppSchema::Rfc,
            static fn () => new ContactUpdate(new ContactUpdateData(
                id: 'sh8013',
                addStatuses: [ContactStatus::ClientDeleteProhibited],
                remStatuses: [ContactStatus::ClientUpdateProhibited],
                newPostalInfo: [self::johnDoePostalInfo()],
                newEmail: 'jdoe2@example.com',
                newAuthInfo: 'newPassword',
            )),
            self::RFC . 'contact-update-request-full.xml',
        ];
        yield 'contact update email only' => [
            EppSchema::Rfc,
            static fn () => new ContactUpdate(new ContactUpdateData(id: 'sh8013', newEmail: 'newemail@example.com')),
            self::RFC . 'contact-update-request-minimal.xml',
        ];

        // Host
        yield 'host check' => [
            EppSchema::Rfc,
            static fn () => new HostCheck(['ns1.example.com', 'ns2.example.com', 'ns3.example.com']),
            self::RFC . 'host-check-request.xml',
        ];
        yield 'host info' => [
            EppSchema::Rfc,
            static fn () => new HostInfo('ns1.example.com'),
            self::RFC . 'host-info-request.xml',
        ];
        yield 'host create' => [
            EppSchema::Rfc,
            static fn () => new HostCreate(new HostCreateData('ns1.example.com', [
                new HostAddress('192.0.2.1'),
                new HostAddress('1080:0:0:0:8:800:200C:417A', HostAddressType::V6),
            ])),
            self::RFC . 'host-create-request.xml',
        ];
        yield 'host create without addresses' => [
            EppSchema::Rfc,
            static fn () => new HostCreate(new HostCreateData('ns1.external.example')),
            self::RFC . 'host-create-external-request.xml',
        ];
        yield 'host delete' => [
            EppSchema::Rfc,
            static fn () => new HostDelete('ns1.example.com'),
            self::RFC . 'host-delete-request.xml',
        ];
        yield 'host update' => [
            EppSchema::Rfc,
            static fn () => new HostUpdate(new HostUpdateData(
                name: 'ns1.example.com',
                addAddresses: [new HostAddress('192.0.2.22')],
                addStatuses: [HostStatus::ClientUpdateProhibited],
                remAddresses: [new HostAddress('192.0.2.1')],
                remStatuses: [HostStatus::ClientDeleteProhibited],
                newName: 'ns2.example.com',
            )),
            self::RFC . 'host-update-request-full.xml',
        ];
        yield 'host rename' => [
            EppSchema::Rfc,
            static fn () => new HostUpdate(new HostUpdateData(name: 'ns1.example.com', newName: 'ns2.example.com')),
            self::RFC . 'host-update-request-rename.xml',
        ];

        // Registro.it (Technical Guidelines v4.0)
        yield '.it contact create' => [
            EppSchema::RegistroIt,
            static fn () => new ItContactCreate(new ItContactCreateData(
                base: new ContactCreateData(
                    id: 'mr0001',
                    postalInfo: [new PostalInfo(
                        PostalInfoType::Loc,
                        'Mario Rossi',
                        'Mario Rossi',
                        new Address(['Via Moruzzi 1'], 'Pisa', 'PI', '56124', 'IT'),
                    )],
                    email: 'mario.rossi@esempio.it',
                    voice: new Phone('+39.050315', '2111'),
                ),
                consentForPublishing: true,
                registrant: new ItRegistrantData('IT', EntityType::ItalianAndForeignNaturalPerson, 'RSSMRA64C14G702Q'),
            )),
            self::IT . 'contact-create-registrant-request.xml',
        ];
        yield '.it contact create (edu.it registrant)' => [
            EppSchema::RegistroIt,
            static fn () => new ItContactCreate(new ItContactCreateData(
                base: new ContactCreateData(
                    id: 'ITC-EDU-001',
                    postalInfo: [new PostalInfo(
                        PostalInfoType::Loc,
                        'Istituto Comprensivo Esempio',
                        'Istituto Comprensivo Esempio',
                        new Address(['Via Scuola 10'], 'Roma', 'RM', '00100', 'IT'),
                    )],
                    email: 'scuola@esempio.edu.it',
                    voice: new Phone('+39.0612345679'),
                ),
                consentForPublishing: true,
                registrant: new ItRegistrantData('IT', EntityType::PublicOrganization, '80231570583', 'RMIC8BK005'),
            )),
            self::IT . 'edu-contact-create-registrant-request.xml',
        ];
        yield '.it contact update' => [
            EppSchema::RegistroIt,
            static fn () => new ItContactUpdate(new ItContactUpdateData(new ContactUpdateData(
                id: 'mr0001',
                addStatuses: [ContactStatus::ClientDeleteProhibited],
                newVoice: new Phone('+39.05863152111'),
                newEmail: 'info@esempio.it',
            ))),
            self::IT . 'contact-update-request.xml',
        ];
        yield '.it contact update (address and consent)' => [
            EppSchema::RegistroIt,
            static fn () => new ItContactUpdate(new ItContactUpdateData(
                base: new ContactUpdateData(id: 'mm001'),
                newConsentForPublishing: false,
                newAddress: new Address(['Via Garibaldi 2'], 'Pisa', 'PI', '56124', 'IT'),
            )),
            null,
        ];
        yield '.it domain create with DS (§5.5)' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainCreate(new ItDomainCreateData(
                new DomainCreateData(
                    name: 'esempio.it',
                    period: new Period(1),
                    nameservers: ['x.dns.it', 'y.dns.it'],
                    registrant: 'mm001',
                    authInfo: '22fooBAR',
                ),
                new DsData(12345, 3, 1, '4347d0f8ba661234a8eadc005e2e1d1b646c9682'),
            )),
            self::IT . 'domain-create-dnssec-request.xml',
        ];
        yield '.it domain update: replace the DS record (§5.6)' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainUpdate(ItDomainUpdateData::dsRecords('esempio.it', new SecDnsUpdateData(
                addDsData: [
                    new DsData(45063, 3, 2, 'E9B696C3AC8644735BF0A6409BE6D77BBFB4142D667E0EB0D41AD75BCC9D0D43'),
                ],
                remDsData: [new DsData(12345, 3, 1, '4347d0f8ba661234a8eadc005e2e1d1b646c9682')],
            ))),
            self::IT . 'domain-update-dnssec-replace-request.xml',
        ];
        yield '.it domain update: remove every DS record (§5.6)' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainUpdate(
                ItDomainUpdateData::dsRecords('esempio.it', new SecDnsUpdateData(removeAll: true)),
            ),
            self::IT . 'domain-update-dnssec-remove-all-request.xml',
        ];
        yield '.it domain update: name servers and DS record together' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainUpdate(ItDomainUpdateData::nameservers(
                'esempio.it',
                add: ['n.dns.it'],
                remove: ['m.dns.it'],
                dsRecords: new SecDnsUpdateData(
                    addDsData: [new DsData(45063, 13, 2, str_repeat('a1', 32))],
                ),
            )),
            null,
        ];
        yield '.it domain create' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainCreate(new ItDomainCreateData(new DomainCreateData(
                name: 'esempio.it',
                period: new Period(1),
                nameservers: [
                    new Nameserver('ns1.esempio.it', [new HostAddress('193.205.245.70')]),
                    new Nameserver('ns2.esempio.it', [new HostAddress('193.205.245.77')]),
                ],
                registrant: 'mr0001',
                authInfo: '22fooBAR',
            ))),
            self::IT . 'domain-create-request.xml',
        ];
        yield '.it domain info' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainInfo('esempio.it', '22fooBAR'),
            null,
        ];
        yield '.it domain info with infContacts' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainInfo('esempio.it', '22fooBAR', withRegistrant: true),
            self::IT . 'domain-info-infcontacts-request.xml',
        ];
        yield '.it domain update: replace a name server (§3.2.2.2 example 2)' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainUpdate(ItDomainUpdateData::nameservers(
                'esempio.it',
                add: [new Nameserver('ns4.esempio.it', [new HostAddress('193.205.245.9')])],
                remove: ['ns1.esempio.it'],
            )),
            self::IT . 'domain-update-replace-nameserver-request.xml',
        ];
        yield '.it domain update: change the address of a name server (§3.2.2.2 example 3)' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainUpdate(ItDomainUpdateData::nameservers(
                'esempio.it',
                add: [new Nameserver('ns3.esempio.it', [new HostAddress('193.205.245.8')])],
                remove: ['ns3.esempio.it'],
            )),
            self::IT . 'domain-update-change-ip-request.xml',
        ];
        yield '.it domain update: new configuration in dnsHold (§3.2.2.2 example 4)' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainUpdate(
                ItDomainUpdateData::nameservers('esempio.it', add: ['ns1.example.com', 'ns3.example.com']),
            ),
            self::IT . 'domain-update-dnshold-request.xml',
        ];
        yield '.it domain update: change from the validated configuration (§3.2.2.2 example 5)' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainUpdate(ItDomainUpdateData::nameservers(
                'esempio.it',
                add: [new Nameserver('ns1.esempio.it', [new HostAddress('193.205.245.6')])],
                remove: ['ns1.example.com'],
            )),
            self::IT . 'domain-update-pendingupdate-request.xml',
        ];
        yield '.it domain update: back to the validated configuration (§3.2.2.2 example 6)' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainUpdate(ItDomainUpdateData::nameservers(
                'esempio.it',
                add: ['ns1.example.com', 'ns2.example.com'],
                remove: ['ns1.example.com', 'ns2.example.com'],
            )),
            self::IT . 'domain-update-revert-request.xml',
        ];
        yield '.it domain update: Registrant (§3.3.2)' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainUpdate(ItDomainUpdateData::registrant('esempio.it', 'mr002', 'NEW2BARfoo')),
            self::IT . 'domain-update-registrant-request.xml',
        ];
        yield '.it domain update: statuses with authInfo' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainUpdate(ItDomainUpdateData::statuses(
                'esempio.it',
                add: [DomainStatus::ClientTransferProhibited],
                remove: [DomainStatus::ClientUpdateProhibited],
                newAuthInfo: 'NewSecurePass456!',
            )),
            null,
        ];
        yield '.it domain update: restore (§3.7.4.2)' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainUpdate(ItDomainUpdateData::restore('esempio.it')),
            self::IT . 'domain-update-restore-request.xml',
        ];
        yield '.it domain transfer: request (§3.4.2)' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainTransfer(ItDomainTransferData::request('esempio.it', '22fooBAR')),
            self::IT . 'domain-transfer-request-request.xml',
        ];
        yield '.it domain transfer: cancel (§3.4.4)' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainTransfer(ItDomainTransferData::cancel('esempio.it', '22fooBAR')),
            self::IT . 'domain-transfer-cancel-request.xml',
        ];
        yield '.it domain transfer: approve (§3.4.6)' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainTransfer(ItDomainTransferData::approve('esempio.it', '22fooBAR')),
            self::IT . 'domain-transfer-approve-request.xml',
        ];
        yield '.it domain transfer: reject (§3.4.8)' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainTransfer(ItDomainTransferData::reject('esempio.it', '22fooBAR')),
            self::IT . 'domain-transfer-reject-request.xml',
        ];
        yield '.it domain transfer: query (§4.2.3.1)' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainTransfer(ItDomainTransferData::query('esempio.it', '22fooBAR')),
            self::IT . 'domain-transfer-query-request.xml',
        ];
        yield '.it domain transfer: query without authInfo' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainTransfer(ItDomainTransferData::query('esempio.it')),
            null,
        ];
        yield '.it domain transfer-trade (§3.5.2)' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainTransfer(
                ItDomainTransferData::trade('esempio.it', '22fooBAR', 'ml001', 'NEW2fooBAR'),
            ),
            self::IT . 'domain-transfer-trade-request.xml',
        ];
        yield '.it domain update: authInfo' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainUpdate(ItDomainUpdateData::authInfo('esempio.it', 'NewSecurePass456!')),
            null,
        ];

        // EURid: official examples of the Registrar Extranet unless the fixture says hand-written
        yield 'EURid contact create: tech (contact-create01)' => [
            EppSchema::Eurid,
            static fn () => new EuridContactCreate(new EuridContactCreateData(
                base: new ContactCreateData(
                    id: 'client_id001',
                    postalInfo: [new PostalInfo(
                        PostalInfoType::Loc,
                        'Teki-Sue Porter',
                        'Tech Support Unlimited',
                        new Address(['Main Street 122'], 'Nowhere City', null, '1234', 'BE'),
                    )],
                    email: 'nobody@example.eu',
                    voice: new Phone('+32.123456789'),
                    fax: new Phone('+32.123456790'),
                ),
                type: EuridContactType::Tech,
                naturalPerson: false,
                lang: 'en',
            )),
            self::EU . 'contact-create-tech-request.xml',
        ];
        yield 'EURid contact create: registrant, natural person (contact-create02)' => [
            EppSchema::Eurid,
            static fn () => new EuridContactCreate(new EuridContactCreateData(
                base: new ContactCreateData(
                    id: 'client_id002',
                    postalInfo: [new PostalInfo(
                        PostalInfoType::Loc,
                        'Ann Onimous',
                        null,
                        new Address(['Main Street 122'], 'Spiff City', 'Far Faraway County', '1234', 'BE'),
                    )],
                    email: 'nobody@example.com',
                    voice: new Phone('+32.12345678911'),
                ),
                type: EuridContactType::Registrant,
                naturalPerson: true,
                lang: 'en',
            )),
            self::EU . 'contact-create-registrant-request.xml',
        ];
        yield 'EURid contact create: registrant, organisation (contact-create03)' => [
            EppSchema::Eurid,
            static fn () => new EuridContactCreate(new EuridContactCreateData(
                base: new ContactCreateData(
                    id: 'client_id003',
                    postalInfo: [new PostalInfo(
                        PostalInfoType::Loc,
                        'Ann Ployee',
                        'ACME Intercontinental',
                        new Address(
                            ['Main Street 122', 'Building 5', 'P.O. Box 123'],
                            'Nowhere City',
                            null,
                            '1234',
                            'BE',
                        ),
                    )],
                    email: 'nobody@example.com',
                    voice: new Phone('+32.123456789'),
                    fax: new Phone('+32.123456790'),
                ),
                type: EuridContactType::Registrant,
                naturalPerson: false,
                lang: 'en',
                vat: 'VAT1234567890',
            )),
            self::EU . 'contact-create-registrant-org-request.xml',
        ];
        yield 'EURid contact create: country of citizenship (contact-create07)' => [
            EppSchema::Eurid,
            static fn () => new EuridContactCreate(new EuridContactCreateData(
                base: new ContactCreateData(
                    id: 'client_id001',
                    postalInfo: [new PostalInfo(
                        PostalInfoType::Loc,
                        'Ine Legible',
                        null,
                        new Address(['Main Street 122'], 'Nowhere City', null, '1234', 'BE'),
                    )],
                    email: 'nobody@example.com',
                    voice: new Phone('+32.123456789'),
                    fax: new Phone('+32.123456790'),
                ),
                type: EuridContactType::Registrant,
                naturalPerson: true,
                lang: 'en',
                countryOfCitizenship: 'BE',
            )),
            self::EU . 'contact-create-citizenship-request.xml',
        ];
        yield 'EURid contact update (contact-update03)' => [
            EppSchema::Eurid,
            static fn () => new EuridContactUpdate(new EuridContactUpdateData(
                base: new ContactUpdateData(
                    id: 'c2190',
                    newPostalInfo: [new PostalInfo(
                        PostalInfoType::Loc,
                        'updated contact name',
                        '',
                        new Address(
                            ['updated street', 'updated street 2', 'updated street 3'],
                            'updated city',
                            'province',
                            '1234',
                            'BE',
                        ),
                    )],
                    newVoice: new Phone('+32.1234'),
                    newFax: new Phone('+32.1234'),
                    newEmail: 'c100016@example.com',
                ),
                newNaturalPerson: true,
                newLang: 'en',
                newVat: 'BE3455345645',
                newCountryOfCitizenship: 'BE',
            )),
            self::EU . 'contact-update-request.xml',
        ];
        yield 'EURid contact info (contact-info01)' => [
            EppSchema::Eurid,
            static fn () => new ContactInfo('c57'),
            self::EU . 'contact-info-request.xml',
        ];
        yield 'EURid domain create' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainCreate(new EuridDomainCreateData(new DomainCreateData(
                name: 'example.eu',
                period: new Period(1),
                nameservers: [new Nameserver('ns1.example.eu', [new HostAddress('192.0.2.1')]), 'ns.example.net'],
                registrant: 'c123',
                techContact: 'c456',
                billingContact: 'c789',
            ))),
            self::EU . 'domain-create-request.xml',
        ];
        yield 'EURid domain create with domain-ext' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainCreate(new EuridDomainCreateData(
                base: new DomainCreateData(
                    name: 'example.eu',
                    period: new Period(24, PeriodUnit::Month),
                    nameservers: [],
                    registrant: 'c123',
                    billingContact: 'c789',
                ),
                onsiteContacts: ['c321'],
                resellerContact: 'c654',
                nsgroups: ['nsg-1', 'nsg-2'],
                keygroup: 'kg-1',
                registrarReference: 'order/2026-12_16+a',
            )),
            self::EU . 'domain-create-ext-request.xml',
        ];
        yield 'EURid info registrarFinance (D.8.1)' => [
            EppSchema::Eurid,
            static fn () => new EuridRegistrarFinanceInfo(),
            self::EU . 'registrar-finance-request.xml',
        ];
        yield 'EURid info registrarHitPoints (D.8.2)' => [
            EppSchema::Eurid,
            static fn () => new EuridRegistrarHitPointsInfo(),
            self::EU . 'registrar-hit-points-request.xml',
        ];
        yield 'EURid info registrationLimit (D.8.3)' => [
            EppSchema::Eurid,
            static fn () => new EuridRegistrationLimitInfo(),
            self::EU . 'registration-limit-request.xml',
        ];
        yield 'EURid info dnsQuality (D.3.4)' => [
            EppSchema::Eurid,
            static fn () => new EuridDnsQualityInfo('somedomain.eu'),
            self::EU . 'dns-quality-request.xml',
        ];
        yield 'EURid info DNSSEC eligibility (D.3.5)' => [
            EppSchema::Eurid,
            static fn () => new EuridDnssecEligibilityInfo('somedomain.eu'),
            self::EU . 'dnssec-eligibility-request.xml',
        ];
        yield 'EURid info DNSSEC eligibility of an IDN (D.3.5)' => [
            EppSchema::Eurid,
            static fn () => new EuridDnssecEligibilityInfo('αβααβα-1522153897567'),
            self::EU . 'dnssec-eligibility-idn-request.xml',
        ];
        yield 'EURid nsgroup check (nsgroup-check02)' => [
            EppSchema::Eurid,
            static fn () => new EuridNsgroupCheck(['nsg-a-1349684934', 'nsg-b-0123456789', 'my-ns-group', 'café']),
            self::EU . 'nsgroup-check-request.xml',
        ];
        yield 'EURid nsgroup create (nsgroup-create01)' => [
            EppSchema::Eurid,
            static fn () => new EuridNsgroupCreate('nsgroup-1349428719', ['ns1.some-domain.eu', 'ns.пример.eu']),
            self::EU . 'nsgroup-create-request.xml',
        ];
        yield 'EURid nsgroup create without name servers (nsgroup-create02)' => [
            EppSchema::Eurid,
            static fn () => new EuridNsgroupCreate('nsgroup-13123455678'),
            self::EU . 'nsgroup-create-empty-request.xml',
        ];
        yield 'EURid nsgroup info (nsgroup-info01)' => [
            EppSchema::Eurid,
            static fn () => new EuridNsgroupInfo('nsgroup-1349428719'),
            self::EU . 'nsgroup-info-request.xml',
        ];
        yield 'EURid nsgroup info with a transfer code (nsgroup-info02)' => [
            EppSchema::Eurid,
            static fn () => new EuridNsgroupInfo('nsg-a-1349684934', 'XXXX-342L-DPZY-K6UW'),
            self::EU . 'nsgroup-info-authinfo-request.xml',
        ];
        yield 'EURid nsgroup update (nsgroup-update01)' => [
            EppSchema::Eurid,
            static fn () => new EuridNsgroupUpdate('nsgroup-1349428719', [
                'ns1.пример.ею',
                'ns2.пример.ею',
                'ns3.пример.ею',
                'ns4.пример.ею',
                'ns5.пример.ею',
                'ns6.пример.ею',
                'ns7.пример.ею',
                'ns1.пример.eu',
                'ns2.пример.eu',
            ]),
            self::EU . 'nsgroup-update-request.xml',
        ];
        yield 'EURid nsgroup delete (nsgroup-delete01)' => [
            EppSchema::Eurid,
            static fn () => new EuridNsgroupDelete('nsgroup-phenix'),
            self::EU . 'nsgroup-delete-request.xml',
        ];
        yield 'EURid keygroup check (keygroup-check02)' => [
            EppSchema::Eurid,
            static fn () => new EuridKeygroupCheck(['keygroup-135089830472', 'keygroup-1350898304165']),
            self::EU . 'keygroup-check-request.xml',
        ];
        yield 'EURid keygroup create without keys (keygroup-create01)' => [
            EppSchema::Eurid,
            static fn () => new EuridKeygroupCreate('keygroup-135089830472'),
            self::EU . 'keygroup-create-empty-request.xml',
        ];
        yield 'EURid keygroup create (keygroup-create02)' => [
            EppSchema::Eurid,
            static fn () => new EuridKeygroupCreate('keygroup-1350898304165', [new KeyData(256, 3, 7, self::KG_ZSK_7)]),
            self::EU . 'keygroup-create-request.xml',
        ];
        yield 'EURid keygroup create with algorithms 13-16 (keygroup-create04)' => [
            EppSchema::Eurid,
            static fn () => new EuridKeygroupCreate('keygroup-1573042860938', [
                new KeyData(257, 3, 13, self::KG_KSK_13),
                new KeyData(257, 3, 14, self::KG_KSK_14),
                new KeyData(256, 3, 15, self::KG_ZSK_15),
                new KeyData(257, 3, 16, self::KG_KSK_16),
            ]),
            self::EU . 'keygroup-create-algorithms-request.xml',
        ];
        yield 'EURid keygroup info (keygroup-info02)' => [
            EppSchema::Eurid,
            static fn () => new EuridKeygroupInfo('keygroup-1350898304165'),
            self::EU . 'keygroup-info-request.xml',
        ];
        yield 'EURid keygroup info with a transfer code (keygroup-info04)' => [
            EppSchema::Eurid,
            static fn () => new EuridKeygroupInfo('keygroup-135089830472', 'XXXX-3W74-EVHN-S5TD'),
            self::EU . 'keygroup-info-authinfo-request.xml',
        ];
        yield 'EURid keygroup update removing every key (keygroup-update01)' => [
            EppSchema::Eurid,
            static fn () => new EuridKeygroupUpdate('keygroup-1350898304275'),
            self::EU . 'keygroup-update-empty-request.xml',
        ];
        yield 'EURid keygroup update (keygroup-update02)' => [
            EppSchema::Eurid,
            static fn () => new EuridKeygroupUpdate('keygroup-135089830472', [new KeyData(257, 3, 7, self::KG_KSK_7)]),
            self::EU . 'keygroup-update-request.xml',
        ];
        yield 'EURid keygroup delete (keygroup-delete01)' => [
            EppSchema::Eurid,
            static fn () => new EuridKeygroupDelete('keygroup-135089830472'),
            self::EU . 'keygroup-delete-request.xml',
        ];
        yield 'EURid poll req (poll01)' => [
            EppSchema::Eurid,
            static fn () => new Poll(PollOp::Req),
            self::EU . 'poll-req-request.xml',
        ];
        yield 'EURid poll ack (poll02)' => [
            EppSchema::Eurid,
            static fn () => new Poll(PollOp::Ack, '915cef35-cd28-4ae2-a5a0-796cc0bf131f'),
            self::EU . 'poll-ack-request.xml',
        ];
        yield 'EURid domain check (domain-check01)' => [
            EppSchema::Eurid,
            static fn () => new DomainCheck([
                'some-domain-info-0000000000.eu',
                'some-domain-info-1349951245.eu',
                'some-domain-info-1349951246.eu',
                'some-domain-info-1349951247.eu',
                'andalucia.eu',
                'andalucía.eu',
                'agias.eu',
                'rey-españa.eu',
                '20karat.eu',
                'crédit-suisse.eu',
                'bandit-corp.eu',
                'court-order-seized.eu',
                'abcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyzabcdefghijklm.eu',
            ]),
            self::EU . 'domain-check-request.xml',
        ];
        yield 'EURid domain info (domain-info01)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainInfo('somedomain'),
            self::EU . 'domain-info-request.xml',
        ];
        yield 'EURid domain info with the transfer code of another Registrar (domain-info03)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainInfo('abcabc-100073376798', 'XXXX-3DE9-YFMM-K3HR'),
            self::EU . 'domain-info-authinfo-request.xml',
        ];
        yield 'EURid domain info: request a transfer code (domain-info02)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainInfo('somedomain.eu', transferCode: EuridTransferCodeAction::Request),
            self::EU . 'domain-info-request-code-request.xml',
        ];
        yield 'EURid domain info: cancel the transfer code (domain-info08)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainInfo('somedomain.eu', transferCode: EuridTransferCodeAction::Cancel),
            self::EU . 'domain-info-cancel-code-request.xml',
        ];
        yield 'EURid domain transfer request (domain-transfer02)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainTransfer(EuridDomainTransferData::request(
                name:           'some-domain-nãme',
                authInfo:       'XXXX-3TZ2-RNSJ-4ACY',
                registrant:     'c263',
                billingContact: 'c262',
                techContacts:   ['c264'],
                onsiteContacts: ['c265'],
                period:         new Period(1),
            )),
            self::EU . 'domain-transfer-request.xml',
        ];
        yield 'EURid domain transfer request with name servers and groups' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainTransfer(EuridDomainTransferData::request(
                name:               'somedomain.eu',
                authInfo:           'XXXX-3UXL-XRK3-KUT4',
                registrant:         'c273',
                billingContact:     'c272',
                onsiteContacts:     ['c275'],
                resellerContact:    'c276',
                nameservers:        [
                    new Nameserver('ns1.somedomain.eu', [new HostAddress('192.0.2.0')]),
                    'ns.example.net',
                ],
                nsgroups:           ['nsgroup-1573042692275'],
                keygroup:           'kg-1',
                registrarReference: 'registrar-reference',
            )),
            null,
        ];
        yield 'EURid domain transfer query (domain-transfer05)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainTransfer(EuridDomainTransferData::query('вмкйршаудхыийведйкгг.ею')),
            self::EU . 'domain-transfer-query-request.xml',
        ];
        yield 'EURid domain create with DNSSEC keys (as domain-create04)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainCreate(new EuridDomainCreateData(
                base: new DomainCreateData(
                    name: 'somedomain.eu',
                    period: new Period(1),
                    nameservers: [new Nameserver('a.somedomain.eu', [new HostAddress('192.0.2.4')])],
                    registrant: 'c122',
                    techContact: 'c123',
                    billingContact: 'c121',
                ),
                onsiteContacts: ['c124'],
                keyData: [new KeyData(257, 3, 7, self::EU_KSK_7), new KeyData(256, 3, 7, self::EU_ZSK_7)],
            )),
            self::EU . 'domain-create-keys-request.xml',
        ];
        yield 'EURid domain update: add keys (domain-update03)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainUpdate(new EuridDomainUpdateData(
                base: new DomainUpdateData('somedomain'),
                secDns: new SecDnsUpdateData(addKeyData: [
                    new KeyData(256, 3, 5, self::EU_ZSK_5),
                    new KeyData(257, 3, 5, self::EU_KSK_5),
                ]),
            )),
            self::EU . 'domain-update-add-keys-request.xml',
        ];
        yield 'EURid domain update: remove all keys (domain-update04)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainUpdate(new EuridDomainUpdateData(
                base: new DomainUpdateData('somedomain.eu'),
                secDns: new SecDnsUpdateData(removeAll: true),
            )),
            self::EU . 'domain-update-remove-all-keys-request.xml',
        ];
        yield 'EURid domain update: remove a key (domain-update07)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainUpdate(new EuridDomainUpdateData(
                base: new DomainUpdateData('somedomain'),
                secDns: new SecDnsUpdateData(remKeyData: [new KeyData(257, 3, 5, self::EU_KSK_5_OLD)]),
            )),
            self::EU . 'domain-update-remove-key-request.xml',
        ];
        yield 'EURid domain transfer with name servers and keys (domain-transfer06)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainTransfer(EuridDomainTransferData::request(
                name:               'somedomain.eu',
                authInfo:           'XXXX-3PAN-JW6J-EU6Z',
                registrant:         'c2434',
                billingContact:     'c2433',
                onsiteContacts:     ['c2436'],
                nameservers:        [
                    new Nameserver('ns1.somedomain.eu', [new HostAddress('198.51.100.0')]),
                    new Nameserver('ns2.somedomain.eu', [
                        new HostAddress('192.0.2.0'),
                        new HostAddress('2001:db8:85a3:0:0:8a2e:370:1234', HostAddressType::V6),
                    ]),
                ],
                registrarReference: 'registrar-reference',
                keyData:            [new KeyData(257, 3, 7, self::EU_KSK_7), new KeyData(256, 3, 7, self::EU_ZSK_7)],
            )),
            self::EU . 'domain-transfer-keys-request.xml',
        ];
        yield 'EURid domain renew (domain-renew01)' => [
            EppSchema::Eurid,
            static fn () => new DomainRenew(new DomainRenewData(
                'somedomain.eu',
                new \DateTimeImmutable('2024-02-28'),
                new Period(5),
            )),
            self::EU . 'domain-renew-request.xml',
        ];
        yield 'EURid domain delete: scheduled (domain-delete01)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainDelete(EuridDomainDeleteData::scheduled(
                'somedomain.eu',
                new \DateTimeImmutable('2024-02-28 01:00:00', new \DateTimeZone('Europe/Brussels')),
            )),
            self::EU . 'domain-delete-scheduled-request.xml',
        ];
        yield 'EURid domain delete: date in the past (domain-delete03)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainDelete(EuridDomainDeleteData::scheduled(
                'somedomain.eu',
                new \DateTimeImmutable('2010-01-01T00:00:00Z'),
            )),
            self::EU . 'domain-delete-past-request.xml',
        ];
        yield 'EURid domain delete: cancel the scheduled deletion (domain-undelete01)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainDelete(EuridDomainDeleteData::cancelScheduled('somedomain.eu')),
            self::EU . 'domain-delete-cancel-request.xml',
        ];
        yield 'EURid domain delete: immediate (domain-delete02)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainDelete(EuridDomainDeleteData::immediate('somedomain.eu')),
            self::EU . 'domain-delete-immediate-request.xml',
        ];
        yield 'EURid domain update (domain-update01)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainUpdate(new EuridDomainUpdateData(
                base: new DomainUpdateData(
                    name: 'somedomain',
                    addContacts: [new ContactReference('c313', ContactType::Tech)],
                    remContacts: [new ContactReference('c309', ContactType::Tech)],
                    newRegistrant: 'c312',
                ),
                addOnsiteContacts: ['c314'],
                remOnsiteContacts: ['c310'],
            )),
            self::EU . 'domain-update-request.xml',
        ];
        yield 'EURid domain update with domain-ext (domain-update02)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainUpdate(new EuridDomainUpdateData(
                base: new DomainUpdateData(
                    name: 'somedomain',
                    addNameservers: [
                        'ns1.abc.eu',
                        new Nameserver('ns2.somedomain.eu', [new HostAddress('178.32.172.146')]),
                        new Nameserver('ns3.somedomain.eu', [
                            new HostAddress('2001:67c:9c:1::184', HostAddressType::V6),
                        ]),
                    ],
                    addContacts: [
                        new ContactReference('c320', ContactType::Tech),
                        new ContactReference('c321', ContactType::Tech),
                    ],
                ),
                addOnsiteContacts: ['c322'],
                addResellerContact: 'c319',
                addNsgroups: ['nsgroup-1573042729356'],
                addKeygroup: 'keygroup-1573042729607',
            )),
            self::EU . 'domain-update-ext-request.xml',
        ];
        yield 'EURid domain update: remove name servers and glue (domain-update06)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainUpdate(new EuridDomainUpdateData(new DomainUpdateData(
                name: 'somedomain.eu',
                remNameservers: [
                    new Nameserver('ns1.somedomain.eu', [
                        new HostAddress('2001:db8:85a3:0:0:8a2e:371:7333', HostAddressType::V6),
                    ]),
                    'ns2.some-domain.com',
                ],
            ))),
            self::EU . 'domain-update-rem-ns-request.xml',
        ];
        yield 'EURid domain update: add glue records (domain-update08)' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainUpdate(new EuridDomainUpdateData(new DomainUpdateData(
                name: 'somedomain.eu',
                addNameservers: [
                    new Nameserver('ns1.somedomain.eu', [new HostAddress('203.0.113.0')]),
                    new Nameserver('ns1.somedomain.eu', [
                        new HostAddress('2001:db8:85a3:0:0:8a2e:371:7334', HostAddressType::V6),
                    ]),
                    new Nameserver('ns2.somedomain.eu', [
                        new HostAddress('192.0.2.0'),
                        new HostAddress('2001:db8:85a3:0:0:8a2e:371:7333', HostAddressType::V6),
                    ]),
                ],
            ))),
            self::EU . 'domain-update-glue-request.xml',
        ];
        yield 'EURid domain update: registrar reference in domain-ext:chg' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainUpdate(new EuridDomainUpdateData(
                base: new DomainUpdateData(name: 'example.eu'),
                addOnsiteContacts: ['c321'],
                remOnsiteContacts: ['c322'],
                addResellerContact: 'c654',
                addNsgroups: ['nsg-3'],
                remNsgroups: ['nsg-1'],
                remKeygroup: 'kg-1',
                newRegistrarReference: 'order-2027',
            )),
            self::EU . 'domain-update-registrar-reference-request.xml',
        ];

        // Generic RFC conformance and extensions
        yield 'contact transfer query (RFC 5733 §3.1.3)' => [
            EppSchema::Rfc,
            static fn () => new ContactTransfer('sh8013', TransferOp::Query, '2fooBAR'),
            self::RFC . 'contact-transfer-query-request.xml',
        ];
        yield 'contact transfer request (RFC 5733 §3.2.4)' => [
            EppSchema::Rfc,
            static fn () => new ContactTransfer('sh8013', TransferOp::Request, '2fooBAR'),
            self::RFC . 'contact-transfer-request-request.xml',
        ];
        yield 'restore request on the generic update (RFC 3915 §4.2.5)' => [
            EppSchema::Rfc,
            static fn () => (new DomainUpdate(new DomainUpdateData('example.com'), extensionOnly: true))
                ->withExtension(new RgpRestoreExtension()),
            self::RFC . 'domain-restore-request.xml',
        ];
        yield 'fee check on the generic check (RFC 8748 §5.1.1)' => [
            EppSchema::Rfc,
            static fn () => (new DomainCheck(['example.com', 'example.net', 'example.xyz']))->withExtension(
                new FeeCheckExtension([
                    new FeeCheckCommand(FeeCommandName::Create, new Period(2)),
                    new FeeCheckCommand(FeeCommandName::Renew),
                    new FeeCheckCommand(FeeCommandName::Transfer),
                    new FeeCheckCommand(FeeCommandName::Restore),
                ], 'USD'),
            ),
            self::RFC . 'domain-check-fee-request.xml',
        ];
        yield 'domain create without contacts (RFC 5731, thin registry)' => [
            EppSchema::Rfc,
            static fn () => new DomainCreate(new DomainCreateData('example.com', new Period(1), [])),
            null,
        ];
        yield 'domain info without hosts' => [
            EppSchema::Rfc,
            static fn () => new DomainInfo('example.com', hosts: DomainInfoHosts::None),
            null,
        ];
        yield 'contact update removing voice, fax and org (RFC 5733 §3.2.5)' => [
            EppSchema::Rfc,
            static fn () => new ContactUpdate(new ContactUpdateData(
                'sh8013',
                newPostalInfo: [new PostalInfo(
                    PostalInfoType::Int,
                    'John Doe',
                    null,
                    new Address(['123 Example Dr.'], 'Dulles', 'VA', '20166-6503', 'US'),
                )],
                removeVoice: true,
                removeFax: true,
                removeOrg: true,
            )),
            null,
        ];
        yield 'launch and secDNS on the generic create (RFC 8334, RFC 5910)' => [
            EppSchema::Rfc,
            static fn () => (new DomainCreate(new DomainCreateData('example.com', new Period(1), [], 'jd1234')))
                ->withExtension(
                    new SecDnsExtension(new SecDnsData([new DsData(12345, 13, 2, str_repeat('AB', 32))])),
                    LaunchExtension::create(new LaunchCreate(LaunchPhase::landrush(), LaunchObjectType::Application)),
                    new FeeExtension('create', new FeeCharge('5.00', 'USD')),
                ),
            null,
        ];

        // .it.com
        yield '.it.com domain check with fee (§5)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainCheck(new ItComDomainCheckData(
                ['test-epp3.it.com'],
                [new FeeCheckCommand(FeeCommandName::Create, new Period(1))],
            )),
            self::ITCOM . 'domain-check-fee-request.xml',
        ];
        yield 'fee check with currency and default periods (RFC 8748 §5.1.1)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainCheck(new ItComDomainCheckData(
                ['example.com', 'example.net', 'example.xyz'],
                [
                    new FeeCheckCommand(FeeCommandName::Create, new Period(2)),
                    new FeeCheckCommand(FeeCommandName::Renew),
                    new FeeCheckCommand(FeeCommandName::Transfer),
                    new FeeCheckCommand(FeeCommandName::Restore),
                ],
                feeCurrency: 'USD',
            )),
            self::RFC . 'domain-check-fee-request.xml',
        ];
        yield 'fee create (RFC 8748 §5.2.1)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainCreate(new ItComDomainCreateData(
                base: new DomainCreateData(
                    name:         'example.com',
                    period:       new Period(2),
                    nameservers:  ['ns1.example.net', 'ns2.example.net'],
                    registrant:   'jd1234',
                    adminContact: 'sh8013',
                    techContact:  'sh8013',
                    authInfo:     '2fooBAR',
                ),
                fee: new FeeCharge('5.00', 'USD'),
            )),
            self::RFC . 'domain-create-fee-request.xml',
        ];
        yield 'fee renew (RFC 8748 §5.2.3)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainRenew(new ItComDomainRenewData(
                new DomainRenewData('example.com', new \DateTimeImmutable('2019-04-03'), new Period(5)),
                new FeeCharge('5.00', 'USD'),
            )),
            self::RFC . 'domain-renew-fee-request.xml',
        ];
        yield 'fee transfer (RFC 8748 §5.2.4)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainTransfer(new ItComDomainTransferData(
                new DomainTransferData('example.com', TransferOp::Request, new Period(1), '2fooBAR', 'JD1234-REP'),
                new FeeCharge('5.00', 'USD'),
            )),
            self::RFC . 'domain-transfer-fee-request.xml',
        ];
        yield '.it.com claims check (§25)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainCheck(new ItComDomainCheckData(
                ['brand.it.com'],
                launch: LaunchCheck::claims(),
            )),
            self::ITCOM . 'domain-check-launch-claims-request.xml',
        ];
        yield 'launch claims check (RFC 8334 §3.1.1)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainCheck(new ItComDomainCheckData(
                ['domain1.example', 'domain2.example', 'domain3.example'],
                launch: LaunchCheck::claims(),
            )),
            self::RFC . 'domain-check-launch-claims-request.xml',
        ];
        yield 'launch availability check in a custom phase (RFC 8334 §3.1.2)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainCheck(new ItComDomainCheckData(
                ['domain1.example', 'domain2.example'],
                launch: LaunchCheck::availability(LaunchPhase::custom('idn-release')),
            )),
            self::RFC . 'domain-check-launch-avail-request.xml',
        ];
        yield '.it.com sunrise create (§25)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainCreate(new ItComDomainCreateData(
                base: new DomainCreateData(
                    name:        'brand.it.com',
                    period:      new Period(1),
                    nameservers: [],
                    registrant:  'IT.COM-REGISTRANT132',
                    authInfo:    'XXXXXXXXX',
                ),
                launch: LaunchCreate::sunrise(
                    ['PD94bWwgdmVyc2lvbj0iMS4wIiBlbmNvZGluZz0iVVRGLTgiPz4KPHNtZDpzaWdu...'],
                ),
            )),
            self::ITCOM . 'domain-create-launch-sunrise-request.xml',
        ];
        yield '.it.com claims create (§25)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainCreate(new ItComDomainCreateData(
                base: new DomainCreateData(
                    name:        'brand.it.com',
                    period:      new Period(1),
                    nameservers: [],
                    registrant:  'IT.COM-REGISTRANT132',
                    authInfo:    'XXXXXXXXX',
                ),
                launch: LaunchCreate::claims([new LaunchNotice(
                    '370d0b7c9223372036854775807',
                    new \DateTimeImmutable('2026-11-26T09:00:00Z'),
                    new \DateTimeImmutable('2026-11-24T10:00:00+01:00'),
                    'tmch',
                )]),
            )),
            self::ITCOM . 'domain-create-launch-claims-request.xml',
        ];
        yield '.it.com application info (§25)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainInfo(
                'brand.it.com',
                launch: new LaunchInfo(LaunchPhase::sunrise(), '3f1c2a9e-7b4d-4c1e-9a55-2d0b8f6e1a77'),
            ),
            self::ITCOM . 'domain-info-launch-request.xml',
        ];
        yield 'launch info with the mark (RFC 8334 §3.2)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainInfo(
                'domain.example',
                launch: new LaunchInfo(LaunchPhase::sunrise(), 'abc123', includeMark: true),
            ),
            self::RFC . 'domain-info-launch-request.xml',
        ];
        yield 'launch update of an application (RFC 8334 §3.4)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainUpdate(new ItComDomainUpdateData(
                new DomainUpdateData(
                    'domain.example',
                    addNameservers: ['ns2.domain.example'],
                    remNameservers: ['ns1.domain.example'],
                ),
                launch: new LaunchApplication(LaunchPhase::sunrise(), 'abc123'),
            )),
            self::RFC . 'domain-update-launch-request.xml',
        ];
        yield 'launch delete of an application (RFC 8334 §3.5)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainDelete(
                'domain.example',
                new LaunchApplication(LaunchPhase::sunrise(), 'abc123'),
            ),
            self::RFC . 'domain-delete-launch-request.xml',
        ];
        yield 'unset the authorization information with domain:null (RFC 9154 §5.2)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainUpdate(new ItComDomainUpdateData(
                new DomainUpdateData('example.com', addStatuses: [DomainStatus::ClientTransferProhibited]),
                removeAuthInfo: true,
            )),
            self::RFC . 'domain-update-authinfo-null-request.xml',
        ];
        yield 'restore report (RFC 3915 §4.2.5)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainRestore(new ItComDomainRestoreData('example.com', report: new RestoreReport(
                preData:   'Pre-delete registration data goes here.',
                postData:  'Post-restore registration data goes here.',
                delTime:   new \DateTimeImmutable('2003-07-10T22:00:00Z'),
                resTime:   new \DateTimeImmutable('2003-07-20T22:00:00Z'),
                resReason: 'Registrant error.',
                other:     'Supporting information goes here.',
                lang:      'en',
            ))),
            null,
        ];
        yield '.it.com contact check (§7)' => [
            EppSchema::Rfc,
            static fn () => new ContactCheck(['IT.COM-REGISTRANT132']),
            self::ITCOM . 'contact-check-request.xml',
        ];
        yield '.it.com host check (§8)' => [
            EppSchema::Rfc,
            static fn () => new HostCheck(['ns1.dn.it.com']),
            self::ITCOM . 'host-check-request.xml',
        ];
        yield '.it.com host info (§9)' => [
            EppSchema::Rfc,
            static fn () => new HostInfo('ns1.example.it.com'),
            self::ITCOM . 'host-info-request.xml',
        ];
        yield '.it.com host create (§10)' => [
            EppSchema::Rfc,
            static fn () => new HostCreate(new HostCreateData('ns1.example.it.com', [
                new HostAddress('192.0.2.10'),
                new HostAddress('2001:db8::10', HostAddressType::V6),
            ])),
            self::ITCOM . 'host-create-request.xml',
        ];
        yield '.it.com host update (§11)' => [
            EppSchema::Rfc,
            static fn () => new HostUpdate(new HostUpdateData(
                'ns1.example.it.com',
                addAddresses: [new HostAddress('192.0.2.11')],
                addStatuses:  [HostStatus::ClientDeleteProhibited],
                remAddresses: [new HostAddress('192.0.2.10')],
            )),
            self::ITCOM . 'host-update-request.xml',
        ];
        yield '.it.com host delete (§12)' => [
            EppSchema::Rfc,
            static fn () => new HostDelete('ns1.example.it.com'),
            self::ITCOM . 'host-delete-request.xml',
        ];
        yield '.it.com contact info (§13)' => [
            EppSchema::Rfc,
            static fn () => new ContactInfo('IT.COM-BILLING132'),
            self::ITCOM . 'contact-info-request.xml',
        ];
        yield '.it.com restore (§18)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainRestore(
                new ItComDomainRestoreData('test-domain-restore.it.com', new FeeCharge('10.00', 'USD')),
            ),
            self::ITCOM . 'domain-restore-request.xml',
        ];
        yield '.it.com contact delete (§22)' => [
            EppSchema::Rfc,
            static fn () => new ContactDelete('CONTACT-136872'),
            self::ITCOM . 'contact-delete-request.xml',
        ];
        yield '.it.com domain create without name servers and with months (§15)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainCreate(new ItComDomainCreateData(
                base: new DomainCreateData(
                    name:       'example.it.com',
                    period:     new Period(18, PeriodUnit::Month),
                    nameservers: [],
                    registrant: 'c123',
                    authInfo:   '2fooBAR',
                ),
            )),
            null,
        ];

        yield '.it.com domain create with DNSSEC and fee' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainCreate(new ItComDomainCreateData(
                base: new DomainCreateData(
                    name: 'example.it.com',
                    period: new Period(1),
                    nameservers: ['ns1.example.net', 'ns2.example.net'],
                    registrant: 'c123',
                    adminContact: 'c123',
                    techContact: 'c123',
                    billingContact: 'c123',
                    authInfo: '2fooBAR',
                ),
                secDns: new SecDnsData([new DsData(12345, 13, 2, str_repeat('AB', 32))]),
                fee: new FeeCharge('10.00'),
            )),
            null,
        ];
        yield '.it.com domain renew with fee' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainRenew(new ItComDomainRenewData(
                new DomainRenewData('example.it.com', new \DateTimeImmutable('2027-04-03'), new Period(1)),
                new FeeCharge('10.00'),
            )),
            null,
        ];
        yield '.it.com domain transfer with fee' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainTransfer(new ItComDomainTransferData(
                new DomainTransferData('example.it.com', TransferOp::Request, new Period(1), '2fooBAR'),
                new FeeCharge('10.00'),
            )),
            null,
        ];
        yield '.it.com domain update with DNSSEC' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainUpdate(new ItComDomainUpdateData(
                new DomainUpdateData(name: 'example.it.com'),
                new SecDnsUpdateData(addDsData: [new DsData(12345, 13, 2, str_repeat('AB', 32))]),
            )),
            null,
        ];
        yield '.it.com domain restore with fee' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainRestore(
                new ItComDomainRestoreData('example.it.com', new FeeCharge('40.00')),
            ),
            null,
        ];
        // authInfo is mandatory in domain:create and contact:create (RFC 5731, RFC 5733): when it is
        // not given, an empty <pw/> is sent.
        yield 'domain create without authInfo' => [
            EppSchema::Rfc,
            static fn () => new DomainCreate(
                new DomainCreateData('example.com', new Period(1), ['ns1.example.com'], 'jd1234'),
            ),
            null,
        ];
        yield 'contact create without authInfo' => [
            EppSchema::Rfc,
            static fn () => new ContactCreate(
                new ContactCreateData('sh8013', [self::johnDoePostalInfo()], 'jdoe@example.com'),
            ),
            null,
        ];
        yield '.it contact create without authInfo' => [
            EppSchema::RegistroIt,
            static fn () => new ItContactCreate(new ItContactCreateData(
                base: new ContactCreateData(
                    id: 'ITC-REG-002',
                    postalInfo: [new PostalInfo(
                        PostalInfoType::Loc,
                        'Esempio S.r.l.',
                        'Esempio S.r.l.',
                        new Address(['Via Roma 1'], 'Roma', 'RM', '00100', 'IT'),
                    )],
                    email: 'info@esempio.it',
                    voice: new Phone('+39.0612345678'),
                ),
                consentForPublishing: true,
                registrant: new ItRegistrantData('IT', EntityType::CompanyOrOneMemberCompany, '12345678901'),
            )),
            null,
        ];
        yield 'EURid contact create without authInfo' => [
            EppSchema::Eurid,
            static fn () => new EuridContactCreate(new EuridContactCreateData(
                base: new ContactCreateData(
                    'c124',
                    [new PostalInfo(
                        PostalInfoType::Loc,
                        'John Doe',
                        null,
                        new Address(['Rue Neuve 1'], 'Bruxelles', null, '1000', 'BE'),
                    )],
                    'jdoe@example.com',
                    new Phone('+32.21234567'),
                ),
                type: EuridContactType::Onsite,
                naturalPerson: true,
                lang: 'fr',
            )),
            null,
        ];
        yield 'EURid domain create without authInfo' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainCreate(new EuridDomainCreateData(new DomainCreateData(
                name: 'example.eu',
                period: new Period(1),
                nameservers: [],
                registrant: 'c123',
                techContact: 'c456',
                billingContact: 'c789',
            ))),
            null,
        ];
        yield '.it.com domain create without authInfo (RFC 9154)' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainCreate(new ItComDomainCreateData(new DomainCreateData(
                name: 'example.it.com',
                period: new Period(1),
                nameservers: ['ns1.example.net', 'ns2.example.net'],
                registrant: 'c123',
            ))),
            null,
        ];
    }


    /**
     * @param \Closure(): (CommandInterface<ResponseInterface>|Hello) $command
     */
    #[DataProvider('requests')]
    public function testRequestIsValidAgainstRegistrySchemas(
        EppSchema $schema,
        \Closure $command,
        ?string $fixture,
    ): void {
        $xml = $command()->toXml();

        $deviation = self::REGISTRY_DEVIATIONS[$this->dataName()] ?? null;
        if ($deviation !== null) {
            $errors = self::eppSchemaErrors($xml, $schema);
            self::assertCount(1, $errors, 'Only the registry deviation (' . $deviation . ') is expected.');
            self::assertStringContainsString($deviation, $errors[0]);
        } else {
            self::assertValidEppXml($xml, $schema);
        }

        if ($fixture !== null) {
            self::assertEppXmlMatchesFixture($fixture, $xml);
        }
    }


    /**
     * Every concrete command class must appear in at least one request case.
     */
    public function testEveryCommandIsCovered(): void
    {
        $covered = [];
        foreach (self::requests() as [, $command]) {
            $covered[$command()::class] = true;
        }

        $missing = array_diff(self::commandClasses(), array_keys($covered));

        self::assertSame([], array_values($missing), 'Commands without a schema validation case.');
    }

    /**
     * Every request fixture must be compared with the XML generated by a command.
     */
    public function testEveryRequestFixtureIsUsed(): void
    {
        $used = [];
        foreach (self::requests() as [, , $fixture]) {
            if ($fixture !== null) {
                $used[] = realpath($fixture);
            }
        }

        $fixtures = array_map('realpath', glob(dirname(__DIR__, 2) . '/fixtures/xml/*/*-request.xml') ?: []);

        self::assertSame([], array_values(array_diff($fixtures, $used)), 'Request fixtures not used by any test.');
    }

    /**
     * @return list<class-string<CommandInterface<ResponseInterface>>>
     */
    public static function commandClasses(): array
    {
        $root    = dirname(__DIR__, 3) . '/src/Command';
        $classes = [];

        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }

            $relative = substr($file->getPathname(), strlen($root) + 1, -4);
            $class    = 'Eppresso\\Command\\' . str_replace('/', '\\', $relative);
            if (!class_exists($class)) {
                continue;
            }

            if (is_subclass_of($class, CommandInterface::class) && (new \ReflectionClass($class))->isInstantiable()) {
                $classes[] = $class;
            }
        }

        sort($classes);

        return $classes;
    }

    private static function domainCreateData(): DomainCreateData
    {
        return new DomainCreateData(
            name: 'example.com',
            period: new Period(1),
            nameservers: ['ns1.example.com', 'ns2.example.com'],
            registrant: 'jd1234',
            adminContact: 'sh8013',
            techContact: 'sh8013',
            authInfo: '2fooBAR',
        );
    }

    private static function johnDoePostalInfo(): PostalInfo
    {
        return new PostalInfo(
            PostalInfoType::Int,
            'John Doe',
            'Example Inc.',
            new Address(['123 Example Dr.'], 'Dulles', 'VA', '20166-6503', 'US'),
        );
    }
}
