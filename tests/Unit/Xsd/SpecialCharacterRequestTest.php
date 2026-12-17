<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Xsd;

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
use Eppresso\Enum\ContactType;
use Eppresso\Enum\Eurid\EuridContactType;
use Eppresso\Enum\FeeCommandName;
use Eppresso\Enum\It\EntityType;
use Eppresso\Enum\PollOp;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Enum\TransferOp;
use Eppresso\Model\Address;
use Eppresso\Model\ContactReference;
use Eppresso\Model\Fee\FeeCharge;
use Eppresso\Model\Fee\FeeCheckCommand;
use Eppresso\Model\HostAddress;
use Eppresso\Model\It\ItRegistrantData;
use Eppresso\Model\Launch\LaunchApplication;
use Eppresso\Model\Launch\LaunchCreate;
use Eppresso\Model\Launch\LaunchInfo;
use Eppresso\Model\Launch\LaunchNotice;
use Eppresso\Model\Launch\LaunchPhase;
use Eppresso\Model\LoginSec\LoginSecUserAgent;
use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;
use Eppresso\Model\SecDns\KeyData;
use Eppresso\Response\ResponseInterface;
use Eppresso\Tests\Support\Xsd\AssertsEppXml;
use Eppresso\Tests\Support\Xsd\EppSchema;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every command must keep XML special characters and multibyte text intact.
 *
 * Each case fills the text inputs of a command with "& < > \" '", accented letters,
 * IDN U-labels and emoji, then checks that the request is well-formed, valid against
 * the schemas of its registry, and that every value reads back unchanged.
 */
final class SpecialCharacterRequestTest extends TestCase
{
    use AssertsEppXml;

    /** Free text: names, organizations, addresses. */
    private const string TEXT = 'Rossi & Figli <S.r.l.> "Società" \'ok\' ☕😀';

    /** Identifiers (3-16 characters, no spaces): contact IDs, client ID, message ID. */
    private const string ID = 'id&<>"\'è😀';

    /** Registro.it contact IDs: 1-16 letters, digits and hyphens. */
    private const string IT_ID = 'ITC-001';

    /** Passwords and authInfo (6-16 characters, no spaces). */
    private const string PW = 'p&ss<w>"rd\'è😀';

    /** Domain and host names as U-labels. */
    private const string DOMAIN = 'città-&<>"\'😀.example';
    private const string HOST   = 'ns1.città-&<>"\'😀.example';

    private const string EMAIL = 'o\'brien&co<x>"è"@città.example';

    /** The repository object ID of the authInfo owner has a strict pattern in RFC 5731. */
    private const string ROID = 'JD1234-REP';

    /** Commands without text inputs. */
    private const array COMMANDS_WITHOUT_TEXT = [
        Hello::class,
        Logout::class,
        EuridRegistrarFinanceInfo::class,
        EuridRegistrarHitPointsInfo::class,
        EuridRegistrationLimitInfo::class,
    ];

    /**
     * @return iterable<string, array{EppSchema, \Closure(): CommandInterface<ResponseInterface>, list<string>}>
     */
    public static function requests(): iterable
    {
        // Session
        yield 'login' => [
            EppSchema::Rfc,
            static fn () => new Login(new LoginData(self::ID, self::PW, newPw: self::PW . 'x')),
            [self::ID, self::PW, self::PW . 'x'],
        ];
        yield 'login with loginSec' => [
            EppSchema::Rfc,
            static fn () => new Login(new LoginData(
                self::ID,
                self::PW,
                newPw:     self::PW . 'x',
                extURIs:   [RfcNamespaces::LOGIN_SEC],
                loginSec:  true,
                userAgent: new LoginSecUserAgent(self::TEXT, self::TEXT, self::TEXT),
            )),
            [self::ID, self::PW, self::PW . 'x', self::TEXT],
        ];
        yield 'poll ack' => [EppSchema::Rfc, static fn () => new Poll(PollOp::Ack, self::ID), [self::ID]];

        // Domain
        yield 'domain check' => [EppSchema::Rfc, static fn () => new DomainCheck([self::DOMAIN]), [self::DOMAIN]];
        yield 'domain info' => [
            EppSchema::Rfc,
            static fn () => new DomainInfo(self::DOMAIN, self::PW, self::ROID),
            [self::DOMAIN, self::PW],
        ];
        yield 'domain create' => [
            EppSchema::Rfc,
            static fn () => new DomainCreate(self::domainCreateData()),
            [self::DOMAIN, self::HOST, self::ID, self::PW],
        ];
        yield 'domain delete' => [EppSchema::Rfc, static fn () => new DomainDelete(self::DOMAIN), [self::DOMAIN]];
        yield 'domain renew' => [
            EppSchema::Rfc,
            static fn () => new DomainRenew(
                new DomainRenewData(self::DOMAIN, new \DateTimeImmutable('2027-04-03'), new Period(1)),
            ),
            [self::DOMAIN],
        ];
        yield 'domain transfer' => [
            EppSchema::Rfc,
            static fn () => new DomainTransfer(
                new DomainTransferData(self::DOMAIN, TransferOp::Request, new Period(1), self::PW, self::ROID),
            ),
            [self::DOMAIN, self::PW],
        ];
        yield 'domain update' => [
            EppSchema::Rfc,
            static fn () => new DomainUpdate(self::domainUpdateData()),
            [self::DOMAIN, self::HOST, self::ID, self::PW],
        ];

        // Contact
        yield 'contact check' => [EppSchema::Rfc, static fn () => new ContactCheck([self::ID]), [self::ID]];
        yield 'contact info' => [
            EppSchema::Rfc,
            static fn () => new ContactInfo(self::ID, self::PW),
            [self::ID, self::PW],
        ];
        yield 'contact create' => [
            EppSchema::Rfc,
            static fn () => new ContactCreate(self::contactCreateData()),
            [self::ID, self::TEXT, self::EMAIL, self::PW],
        ];
        yield 'contact delete' => [EppSchema::Rfc, static fn () => new ContactDelete(self::ID), [self::ID]];
        yield 'contact update' => [
            EppSchema::Rfc,
            static fn () => new ContactUpdate(self::contactUpdateData()),
            [self::ID, self::TEXT, self::EMAIL, self::PW],
        ];

        // Host
        yield 'host check' => [EppSchema::Rfc, static fn () => new HostCheck([self::HOST]), [self::HOST]];
        yield 'host info' => [EppSchema::Rfc, static fn () => new HostInfo(self::HOST), [self::HOST]];
        yield 'host create' => [
            EppSchema::Rfc,
            static fn () => new HostCreate(new HostCreateData(self::HOST, [new HostAddress('192.0.2.1')])),
            [self::HOST],
        ];
        yield 'host delete' => [EppSchema::Rfc, static fn () => new HostDelete(self::HOST), [self::HOST]];
        yield 'host update' => [
            EppSchema::Rfc,
            static fn () => new HostUpdate(new HostUpdateData(name: self::HOST, newName: 'ns2.' . self::DOMAIN)),
            [self::HOST, 'ns2.' . self::DOMAIN],
        ];

        // Registro.it
        // Registro.it contact IDs allow only letters, digits and hyphens.
        yield '.it contact create' => [
            EppSchema::RegistroIt,
            static fn () => new ItContactCreate(new ItContactCreateData(
                base: new ContactCreateData(
                    id: self::IT_ID,
                    postalInfo: [self::postalInfo()],
                    email: self::EMAIL,
                    voice: new Phone('+39.0612345678'),
                    authInfo: self::PW,
                ),
                consentForPublishing: true,
                registrant: new ItRegistrantData('IT', EntityType::CompanyOrOneMemberCompany, self::ID),
            )),
            [self::IT_ID, self::TEXT, self::EMAIL, self::PW, self::ID],
        ];
        yield '.it contact update' => [
            EppSchema::RegistroIt,
            static fn () => new ItContactUpdate(new ItContactUpdateData(
                base: new ContactUpdateData(id: self::IT_ID, newEmail: self::EMAIL, newAuthInfo: self::PW),
                newAddress: self::postalInfo()->addr,
            )),
            [self::IT_ID, self::TEXT, self::EMAIL, self::PW],
        ];
        yield '.it domain info' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainInfo(self::DOMAIN, self::PW, withRegistrant: true),
            [self::DOMAIN, self::PW],
        ];
        yield '.it domain update' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainUpdate(ItDomainUpdateData::registrant(self::DOMAIN, self::ID, self::PW)),
            [self::DOMAIN, self::ID, self::PW],
        ];
        yield '.it domain transfer-trade' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainTransfer(
                ItDomainTransferData::trade(self::DOMAIN, self::PW, self::ID, self::PW . 'x'),
            ),
            [self::DOMAIN, self::PW, self::ID, self::PW . 'x'],
        ];
        yield '.it domain create' => [
            EppSchema::RegistroIt,
            static fn () => new ItDomainCreate(new ItDomainCreateData(new DomainCreateData(
                name: self::DOMAIN,
                period: new Period(1),
                nameservers: [
                    new Nameserver(self::HOST, [new HostAddress('192.0.2.1')]),
                    new Nameserver('ns2.' . self::DOMAIN, [new HostAddress('192.0.2.2')]),
                ],
                registrant: self::ID,
                authInfo: self::PW,
            ))),
            [self::DOMAIN, self::HOST, self::ID, self::PW],
        ];

        // EURid
        yield 'EURid contact create' => [
            EppSchema::Eurid,
            static fn () => new EuridContactCreate(new EuridContactCreateData(
                base: self::contactCreateData(),
                type: EuridContactType::Registrant,
                naturalPerson: false,
                lang: 'it',
                vat: self::ID,
                whoisEmail: self::EMAIL,
            )),
            [self::ID, self::TEXT, self::EMAIL, self::PW],
        ];
        yield 'EURid contact update' => [
            EppSchema::Eurid,
            static fn () => new EuridContactUpdate(new EuridContactUpdateData(
                base: new ContactUpdateData(
                    id: self::ID,
                    newPostalInfo: [self::postalInfo()],
                    newEmail: self::EMAIL,
                ),
                newVat: self::ID,
                newWhoisEmail: self::EMAIL,
            )),
            [self::ID, self::TEXT, self::EMAIL],
        ];
        yield 'EURid domain create' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainCreate(new EuridDomainCreateData(new DomainCreateData(
                name: self::DOMAIN,
                period: new Period(1),
                nameservers: [new Nameserver(self::HOST, [new HostAddress('192.0.2.1')])],
                registrant: self::ID,
                techContact: self::ID,
                billingContact: self::ID,
                authInfo: self::PW,
            ), onsiteContacts: [self::ID], nsgroups: [self::ID], keygroup: self::ID)),
            [self::DOMAIN, self::HOST, self::ID, self::PW],
        ];
        yield 'EURid domain info' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainInfo(self::DOMAIN, self::PW),
            [self::DOMAIN, self::PW],
        ];
        yield 'EURid domain transfer' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainTransfer(EuridDomainTransferData::request(
                name:           self::DOMAIN,
                authInfo:       self::PW,
                registrant:     self::ID,
                billingContact: self::ID,
                techContacts:   [self::ID],
                nameservers:    [new Nameserver(self::HOST, [new HostAddress('192.0.2.1')])],
                nsgroups:       [self::ID],
            )),
            [self::DOMAIN, self::PW, self::ID, self::HOST],
        ];
        yield 'EURid dnsQuality info' => [
            EppSchema::Eurid,
            static fn () => new EuridDnsQualityInfo(self::DOMAIN),
            [self::DOMAIN],
        ];
        yield 'EURid DNSSEC eligibility info' => [
            EppSchema::Eurid,
            static fn () => new EuridDnssecEligibilityInfo(self::DOMAIN),
            [self::DOMAIN],
        ];
        yield 'EURid nsgroup check' => [
            EppSchema::Eurid,
            static fn () => new EuridNsgroupCheck([self::ID]),
            [self::ID],
        ];
        yield 'EURid nsgroup create' => [
            EppSchema::Eurid,
            static fn () => new EuridNsgroupCreate('nsg-1', [self::HOST]),
            [self::HOST],
        ];
        yield 'EURid nsgroup info' => [
            EppSchema::Eurid,
            static fn () => new EuridNsgroupInfo(self::ID, self::PW),
            [self::ID, self::PW],
        ];
        yield 'EURid nsgroup update' => [
            EppSchema::Eurid,
            static fn () => new EuridNsgroupUpdate('nsg_1', [self::HOST]),
            [self::HOST],
        ];
        yield 'EURid nsgroup delete' => [
            EppSchema::Eurid,
            static fn () => new EuridNsgroupDelete(self::ID),
            [self::ID],
        ];
        yield 'EURid keygroup check' => [
            EppSchema::Eurid,
            static fn () => new EuridKeygroupCheck([self::ID]),
            [self::ID],
        ];
        yield 'EURid keygroup create' => [
            EppSchema::Eurid,
            static fn () => new EuridKeygroupCreate('kg-1', [new KeyData(257, 3, 13, 'AwEAAQ==')]),
            ['kg-1', 'AwEAAQ=='],
        ];
        yield 'EURid keygroup info' => [
            EppSchema::Eurid,
            static fn () => new EuridKeygroupInfo(self::ID, self::PW),
            [self::ID, self::PW],
        ];
        yield 'EURid keygroup update' => [
            EppSchema::Eurid,
            static fn () => new EuridKeygroupUpdate('kg-1', [new KeyData(257, 3, 13, 'AwEAAQ==')]),
            ['kg-1', 'AwEAAQ=='],
        ];
        yield 'EURid keygroup delete' => [
            EppSchema::Eurid,
            static fn () => new EuridKeygroupDelete(self::ID),
            [self::ID],
        ];
        yield 'EURid domain delete' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainDelete(EuridDomainDeleteData::scheduled(
                self::DOMAIN,
                new \DateTimeImmutable('2027-01-15T00:00:00Z'),
            )),
            [self::DOMAIN],
        ];
        yield 'EURid domain update' => [
            EppSchema::Eurid,
            static fn () => new EuridDomainUpdate(new EuridDomainUpdateData(new DomainUpdateData(
                name: self::DOMAIN,
                addNameservers: [new Nameserver(self::HOST, [new HostAddress('192.0.2.1')])],
                remContacts: [new ContactReference(self::ID, ContactType::Tech)],
                newRegistrant: self::ID,
            ), addOnsiteContacts: [self::ID], remNsgroups: [self::ID])),
            [self::DOMAIN, self::HOST, self::ID],
        ];

        yield 'contact transfer' => [
            EppSchema::Rfc,
            static fn () => new ContactTransfer(self::ID, TransferOp::Request, self::PW),
            [self::ID, self::PW],
        ];

        // .it.com
        yield '.it.com application info' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainInfo(
                self::DOMAIN,
                self::PW,
                new LaunchInfo(LaunchPhase::custom(self::ID), self::ID),
            ),
            [self::DOMAIN, self::PW, self::ID],
        ];
        yield '.it.com application delete' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainDelete(
                self::DOMAIN,
                new LaunchApplication(LaunchPhase::sunrise(), self::ID),
            ),
            [self::DOMAIN, self::ID],
        ];
        yield '.it.com claims create' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainCreate(new ItComDomainCreateData(
                base: self::domainCreateData(),
                launch: LaunchCreate::claims([new LaunchNotice(
                    self::ID,
                    new \DateTimeImmutable('2027-01-02T00:00:00Z'),
                    new \DateTimeImmutable('2027-01-01T00:00:00Z'),
                    self::ID,
                )]),
            )),
            [self::DOMAIN, self::ID],
        ];
        yield '.it.com domain check' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainCheck(new ItComDomainCheckData(
                [self::DOMAIN],
                [new FeeCheckCommand(FeeCommandName::Create, new Period(1))],
            )),
            [self::DOMAIN],
        ];
        yield '.it.com domain create' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainCreate(new ItComDomainCreateData(
                base: self::domainCreateData(),
                fee: new FeeCharge('10.00'),
            )),
            [self::DOMAIN, self::HOST, self::ID, self::PW],
        ];
        yield '.it.com domain renew' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainRenew(new ItComDomainRenewData(
                new DomainRenewData(self::DOMAIN, new \DateTimeImmutable('2027-04-03'), new Period(1)),
                new FeeCharge('10.00'),
            )),
            [self::DOMAIN],
        ];
        yield '.it.com domain transfer' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainTransfer(new ItComDomainTransferData(
                new DomainTransferData(self::DOMAIN, TransferOp::Request, new Period(1), self::PW),
                new FeeCharge('10.00'),
            )),
            [self::DOMAIN, self::PW],
        ];
        yield '.it.com domain update' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainUpdate(new ItComDomainUpdateData(self::domainUpdateData())),
            [self::DOMAIN, self::HOST, self::ID, self::PW],
        ];
        yield '.it.com domain restore' => [
            EppSchema::Rfc,
            static fn () => new ItComDomainRestore(new ItComDomainRestoreData(self::DOMAIN, new FeeCharge('40.00'))),
            [self::DOMAIN],
        ];
    }



    /**
     * @param \Closure(): CommandInterface<ResponseInterface> $command
     * @param list<string>                 $expected
     */
    #[DataProvider('requests')]
    public function testSpecialCharactersSurviveTheRequest(EppSchema $schema, \Closure $command, array $expected): void
    {
        $xml = $command()->toXml();

        self::assertValidEppXml($xml, $schema);

        $values = $this->textValues($xml);
        foreach ($expected as $value) {
            self::assertContains($value, $values, 'Value not found unchanged in the request:' . "\n" . $xml);
        }
    }

    /**
     * Every command with text inputs must have a case here.
     */
    public function testEveryCommandWithTextIsCovered(): void
    {
        $covered = [];
        foreach (self::requests() as [, $command]) {
            $covered[$command()::class] = true;
        }

        $missing = array_diff(
            RequestSchemaTest::commandClasses(),
            array_keys($covered),
            self::COMMANDS_WITHOUT_TEXT,
        );

        self::assertSame([], array_values($missing), 'Commands without a special character case.');
    }

    /**
     * @return list<string> The text content of every element and the value of every attribute.
     */
    private function textValues(string $xml): array
    {
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($xml), 'The request is not well-formed.');

        $values = [];
        foreach ((new \DOMXPath($dom))->query('//*[not(*)] | //@*') ?: [] as $node) {
            if ($node instanceof \DOMNode) {
                $values[] = $node->textContent;
            }
        }

        return $values;
    }

    private static function domainCreateData(): DomainCreateData
    {
        return new DomainCreateData(
            name: self::DOMAIN,
            period: new Period(1),
            nameservers: [self::HOST, 'ns2.' . self::DOMAIN],
            registrant: self::ID,
            adminContact: self::ID,
            techContact: self::ID,
            billingContact: self::ID,
            authInfo: self::PW,
        );
    }

    private static function domainUpdateData(): DomainUpdateData
    {
        return new DomainUpdateData(
            name: self::DOMAIN,
            addNameservers: [self::HOST],
            addContacts: [new ContactReference(self::ID, ContactType::Admin)],
            newRegistrant: self::ID,
            newAuthInfo: self::PW,
        );
    }

    private static function contactCreateData(): ContactCreateData
    {
        return new ContactCreateData(
            id: self::ID,
            postalInfo: [self::postalInfo()],
            email: self::EMAIL,
            voice: new Phone('+39.0612345678'),
            authInfo: self::PW,
        );
    }

    private static function contactUpdateData(): ContactUpdateData
    {
        return new ContactUpdateData(
            id: self::ID,
            newPostalInfo: [self::postalInfo()],
            newEmail: self::EMAIL,
            newAuthInfo: self::PW,
        );
    }

    private static function postalInfo(): PostalInfo
    {
        return new PostalInfo(
            PostalInfoType::Loc,
            self::TEXT,
            self::TEXT,
            new Address([self::TEXT, self::TEXT], self::TEXT, self::TEXT, '<&> 1"2\'è', 'IT'),
        );
    }
}
