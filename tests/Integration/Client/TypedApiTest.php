<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client;

use Eppresso\Client\AbstractEppClient;
use Eppresso\Client\EppClient;
use Eppresso\Client\EuridClient;
use Eppresso\Client\ItComClient;
use Eppresso\Client\RegistroItClient;
use Eppresso\Client\RegistroItDeletedClient;
use Eppresso\Command\CommandInterface;
use Eppresso\Command\Contact\ContactCheck;
use Eppresso\Command\Contact\ContactInfo;
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactCreateData;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactUpdateData;
use Eppresso\Command\Contact\Dto\It\ItContactCreateData;
use Eppresso\Command\Contact\Dto\It\ItContactUpdateData;
use Eppresso\Command\Domain\DomainCreate;
use Eppresso\Command\Domain\DomainDelete;
use Eppresso\Command\Domain\DomainRenew;
use Eppresso\Command\Domain\DomainTransfer;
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
use Eppresso\Command\Host\Dto\HostCreateData;
use Eppresso\Command\Host\Dto\HostUpdateData;
use Eppresso\Command\Host\HostCreate;
use Eppresso\Command\It\ItDomainCreate;
use Eppresso\Enum\Eurid\EuridContactType;
use Eppresso\Enum\HostStatus;
use Eppresso\Enum\It\EntityType;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Enum\PollOp;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Enum\TransferOp;
use Eppresso\Model\Address;
use Eppresso\Model\HostAddress;
use Eppresso\Model\It\ItRegistrantData;
use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;
use Eppresso\Model\SecDns\KeyData;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\Contact\ContactCheckResponse;
use Eppresso\Response\Contact\ContactCreateResponse;
use Eppresso\Response\Contact\ContactDeleteResponse;
use Eppresso\Response\Contact\ContactInfoResponse;
use Eppresso\Response\Contact\ContactTransferResponse;
use Eppresso\Response\Contact\ContactUpdateResponse;
use Eppresso\Response\Domain\DomainCheckResponse;
use Eppresso\Response\Domain\DomainCreateResponse;
use Eppresso\Response\Domain\DomainDeleteResponse;
use Eppresso\Response\Domain\DomainInfoResponse;
use Eppresso\Response\Domain\DomainRenewResponse;
use Eppresso\Response\Domain\DomainTransferResponse;
use Eppresso\Response\Domain\DomainUpdateResponse;
use Eppresso\Response\Eurid\EuridContactInfoResponse;
use Eppresso\Response\Eurid\EuridDnsQualityResponse;
use Eppresso\Response\Eurid\EuridDnssecEligibilityResponse;
use Eppresso\Response\Eurid\EuridDomainCheckResponse;
use Eppresso\Response\Eurid\EuridDomainDeleteResponse;
use Eppresso\Response\Eurid\EuridDomainInfoResponse;
use Eppresso\Response\Eurid\EuridDomainRenewResponse;
use Eppresso\Response\Eurid\EuridDomainTransferResponse;
use Eppresso\Response\Eurid\EuridGroupCheckResponse;
use Eppresso\Response\Eurid\EuridGroupResponse;
use Eppresso\Response\Eurid\EuridHitPointsResponse;
use Eppresso\Response\Eurid\EuridKeygroupInfoResponse;
use Eppresso\Response\Eurid\EuridNsgroupInfoResponse;
use Eppresso\Response\Eurid\EuridPollResponse;
use Eppresso\Response\Eurid\EuridRegistrarFinanceResponse;
use Eppresso\Response\Eurid\EuridRegistrationLimitResponse;
use Eppresso\Response\Host\HostCheckResponse;
use Eppresso\Response\Host\HostCreateResponse;
use Eppresso\Response\Host\HostDeleteResponse;
use Eppresso\Response\Host\HostInfoResponse;
use Eppresso\Response\Host\HostUpdateResponse;
use Eppresso\Response\It\ItContactInfoResponse;
use Eppresso\Response\It\ItDomainCreateResponse;
use Eppresso\Response\It\ItDomainInfoResponse;
use Eppresso\Response\It\ItDomainTransferResponse;
use Eppresso\Response\It\ItDomainUpdateResponse;
use Eppresso\Response\It\ItPollResponse;
use Eppresso\Response\ItCom\ItComDomainCheckResponse;
use Eppresso\Response\ItCom\ItComDomainCreateResponse;
use Eppresso\Response\ItCom\ItComDomainDeleteResponse;
use Eppresso\Response\ItCom\ItComDomainInfoResponse;
use Eppresso\Response\ItCom\ItComDomainRenewResponse;
use Eppresso\Response\ItCom\ItComDomainRestoreResponse;
use Eppresso\Response\ItCom\ItComDomainTransferResponse;
use Eppresso\Response\ItCom\ItComDomainUpdateResponse;
use Eppresso\Response\ResponseInterface;
use Eppresso\Response\Session\DcpResponse;
use Eppresso\Response\Session\GreetingResponse;
use Eppresso\Response\Session\PollResponse;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * Typed API of the clients: every typed method sends its command and returns its typed
 * response; execute() returns the response the command declares; the registry clients reject
 * the commands their registry does not accept.
 */
final class TypedApiTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../fixtures/xml/';

    private const string LOGIN_XML = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<epp xmlns="urn:ietf:params:xml:ns:epp-1.0">'
        . '<response><result code="1000"><msg>Command completed successfully</msg></result>'
        . '<trID><clTRID>login</clTRID><svTRID>login-sv</svTRID></trID></response></epp>';

    /**
     * @return iterable<string, array{class-string<AbstractEppClient>, string, \Closure, string, string, string}>
     */
    public static function typedMethods(): iterable
    {
        // [client class, method, call, response fixture, response class, element sent]
        $rfc = EppClient::class;
        yield 'EppClient::domainCheck' => [
            $rfc,
            'domainCheck',
            static fn (EppClient $c) => $c->domainCheck(['example.com']),
            'rfc/domain-check-response.xml',
            DomainCheckResponse::class,
            '<domain:check',
        ];
        yield 'EppClient::contactTransfer' => [
            $rfc,
            'contactTransfer',
            static fn (EppClient $c) => $c->contactTransfer('sh8013', TransferOp::Request, '2fooBAR'),
            'rfc/contact-transfer-request-response.xml',
            ContactTransferResponse::class,
            '<contact:transfer',
        ];
        yield 'EppClient::domainRestore' => [
            $rfc,
            'domainRestore',
            static fn (EppClient $c) => $c->domainRestore('example.com'),
            'rfc/domain-update-rgp-response.xml',
            DomainUpdateResponse::class,
            '<rgp:restore op="request"/>',
        ];
        yield 'EppClient::domainInfo' => [
            $rfc,
            'domainInfo',
            static fn (EppClient $c) => $c->domainInfo('example.com'),
            'rfc/domain-info-response.xml',
            DomainInfoResponse::class,
            '<domain:info',
        ];
        yield 'EppClient::domainCreate' => [
            $rfc,
            'domainCreate',
            static fn (EppClient $c) => $c->domainCreate(self::domainCreateData('example.com')),
            'rfc/domain-create-response.xml',
            DomainCreateResponse::class,
            '<domain:create',
        ];
        yield 'EppClient::domainUpdate' => [
            $rfc,
            'domainUpdate',
            static fn (EppClient $c) => $c->domainUpdate(self::domainUpdateData('example.com')),
            'rfc/domain-update-response.xml',
            DomainUpdateResponse::class,
            '<domain:update',
        ];
        yield 'EppClient::domainDelete' => [
            $rfc,
            'domainDelete',
            static fn (EppClient $c) => $c->domainDelete('example.com'),
            'rfc/domain-delete-response.xml',
            DomainDeleteResponse::class,
            '<domain:delete',
        ];
        yield 'EppClient::domainRenew' => [
            $rfc,
            'domainRenew',
            static fn (EppClient $c) => $c->domainRenew(self::renewData('example.com')),
            'rfc/domain-renew-response.xml',
            DomainRenewResponse::class,
            '<domain:renew',
        ];
        yield 'EppClient::domainTransfer' => [
            $rfc,
            'domainTransfer',
            static fn (EppClient $c) => $c->domainTransfer(self::transferData('example.com')),
            'rfc/domain-transfer-request-response.xml',
            DomainTransferResponse::class,
            '<domain:transfer',
        ];
        yield 'EppClient::contactCheck' => [
            $rfc,
            'contactCheck',
            static fn (EppClient $c) => $c->contactCheck(['sh8013']),
            'rfc/contact-check-response.xml',
            ContactCheckResponse::class,
            '<contact:check',
        ];
        yield 'EppClient::contactInfo' => [
            $rfc,
            'contactInfo',
            static fn (EppClient $c) => $c->contactInfo('sh8013'),
            'rfc/contact-info-response.xml',
            ContactInfoResponse::class,
            '<contact:info',
        ];
        yield 'EppClient::contactCreate' => [
            $rfc,
            'contactCreate',
            static fn (EppClient $c) => $c->contactCreate(self::contactData('sh8013')),
            'rfc/contact-create-response.xml',
            ContactCreateResponse::class,
            '<contact:create',
        ];
        yield 'EppClient::contactUpdate' => [
            $rfc,
            'contactUpdate',
            static fn (EppClient $c) => $c->contactUpdate(self::contactUpdateData('sh8013')),
            'rfc/contact-update-response.xml',
            ContactUpdateResponse::class,
            '<contact:update',
        ];
        yield 'EppClient::contactDelete' => [
            $rfc,
            'contactDelete',
            static fn (EppClient $c) => $c->contactDelete('sh8013'),
            'rfc/contact-delete-response.xml',
            ContactDeleteResponse::class,
            '<contact:delete',
        ];
        yield 'EppClient::hostCheck' => [
            $rfc,
            'hostCheck',
            static fn (EppClient $c) => $c->hostCheck(['ns1.example.com']),
            'rfc/host-check-response.xml',
            HostCheckResponse::class,
            '<host:check',
        ];
        yield 'EppClient::hostInfo' => [
            $rfc,
            'hostInfo',
            static fn (EppClient $c) => $c->hostInfo('ns1.example.com'),
            'rfc/host-info-response.xml',
            HostInfoResponse::class,
            '<host:info',
        ];
        yield 'EppClient::hostCreate' => [
            $rfc,
            'hostCreate',
            static fn (EppClient $c) => $c->hostCreate(new HostCreateData('ns1.example.com')),
            'rfc/host-create-response.xml',
            HostCreateResponse::class,
            '<host:create',
        ];
        yield 'EppClient::hostUpdate' => [
            $rfc,
            'hostUpdate',
            static fn (EppClient $c) => $c->hostUpdate(
                new HostUpdateData('ns1.example.com', newName: 'ns2.example.net'),
            ),
            'rfc/host-update-response.xml',
            HostUpdateResponse::class,
            '<host:update',
        ];
        yield 'EppClient::hostDelete' => [
            $rfc,
            'hostDelete',
            static fn (EppClient $c) => $c->hostDelete('ns1.example.com'),
            'rfc/host-delete-response.xml',
            HostDeleteResponse::class,
            '<host:delete',
        ];

        $it = RegistroItClient::class;
        yield 'RegistroItClient::domainCheck' => [
            $it,
            'domainCheck',
            static fn (RegistroItClient $c) => $c->domainCheck(['esempio.it']),
            'rfc/domain-check-response.xml',
            DomainCheckResponse::class,
            '<domain:check',
        ];
        yield 'RegistroItClient::domainInfo' => [
            $it,
            'domainInfo',
            static fn (RegistroItClient $c) => $c->domainInfo('esempio.it'),
            'it/domain-info-response.xml',
            ItDomainInfoResponse::class,
            '<domain:info',
        ];
        yield 'RegistroItClient::domainCreate' => [
            $it,
            'domainCreate',
            static fn (RegistroItClient $c) => $c->domainCreate(self::itDomainData()),
            'it/domain-create-response.xml',
            ItDomainCreateResponse::class,
            '<domain:create',
        ];
        yield 'RegistroItClient::domainUpdate' => [
            $it,
            'domainUpdate',
            static fn (RegistroItClient $c) => $c->domainUpdate(
                ItDomainUpdateData::nameservers('esempio.it', add: ['ns4.example.net'], remove: ['ns1.example.net']),
            ),
            'it/domain-update-pendingupdate-response.xml',
            ItDomainUpdateResponse::class,
            '<domain:update',
        ];
        yield 'RegistroItClient::domainTransfer' => [
            $it,
            'domainTransfer',
            static fn (RegistroItClient $c) => $c->domainTransfer(
                ItDomainTransferData::request('esempio.it', '22fooBAR'),
            ),
            'it/domain-transfer-request-response.xml',
            ItDomainTransferResponse::class,
            '<domain:transfer',
        ];
        yield 'RegistroItClient::domainDelete' => [
            $it,
            'domainDelete',
            static fn (RegistroItClient $c) => $c->domainDelete('esempio.it'),
            'rfc/domain-delete-response.xml',
            DomainDeleteResponse::class,
            '<domain:delete',
        ];
        yield 'RegistroItClient::poll' => [
            $it,
            'poll',
            static fn (RegistroItClient $c) => $c->poll(),
            'it/poll-domain-deleted-response.xml',
            ItPollResponse::class,
            '<poll op="req"',
        ];
        yield 'RegistroItClient::contactCheck' => [
            $it,
            'contactCheck',
            static fn (RegistroItClient $c) => $c->contactCheck(['mr0001']),
            'rfc/contact-check-response.xml',
            ContactCheckResponse::class,
            '<contact:check',
        ];
        yield 'RegistroItClient::contactInfo' => [
            $it,
            'contactInfo',
            static fn (RegistroItClient $c) => $c->contactInfo('mr0001'),
            'it/contact-info-registrant-response.xml',
            ItContactInfoResponse::class,
            '<contact:info',
        ];
        yield 'RegistroItClient::contactCreate' => [
            $it,
            'contactCreate',
            static fn (RegistroItClient $c) => $c->contactCreate(self::itContactData()),
            'it/contact-create-response.xml',
            ContactCreateResponse::class,
            '<extcon:create',
        ];
        yield 'RegistroItClient::contactUpdate' => [
            $it,
            'contactUpdate',
            static fn (RegistroItClient $c) => $c->contactUpdate(
                new ItContactUpdateData(self::contactUpdateData('mr1')),
            ),
            'it/contact-update-response.xml',
            ContactUpdateResponse::class,
            '<contact:update',
        ];

        $deleted = RegistroItDeletedClient::class;
        yield 'RegistroItDeletedClient::domainCheck' => [
            $deleted,
            'domainCheck',
            static fn (RegistroItDeletedClient $c) => $c->domainCheck(['esempio.it']),
            'rfc/domain-check-response.xml',
            DomainCheckResponse::class,
            '<domain:check',
        ];
        yield 'RegistroItDeletedClient::domainInfo' => [
            $deleted,
            'domainInfo',
            static fn (RegistroItDeletedClient $c) => $c->domainInfo('esempio.it'),
            'it/domain-info-response.xml',
            ItDomainInfoResponse::class,
            '<domain:info',
        ];
        yield 'RegistroItDeletedClient::domainCreate' => [
            $deleted,
            'domainCreate',
            static fn (RegistroItDeletedClient $c) => $c->domainCreate(self::itDomainData()),
            'it/domain-create-response.xml',
            ItDomainCreateResponse::class,
            '<domain:create',
        ];
        yield 'RegistroItDeletedClient::contactCreate' => [
            $deleted,
            'contactCreate',
            static fn (RegistroItDeletedClient $c) => $c->contactCreate(self::itContactData()),
            'it/contact-create-response.xml',
            ContactCreateResponse::class,
            '<extcon:create',
        ];
        yield 'RegistroItDeletedClient::contactUpdate' => [
            $deleted,
            'contactUpdate',
            static fn (RegistroItDeletedClient $c) => $c->contactUpdate(
                new ItContactUpdateData(self::contactUpdateData('mr1')),
            ),
            'it/contact-update-response.xml',
            ContactUpdateResponse::class,
            '<contact:update',
        ];
        yield 'RegistroItClient::contactDelete' => [
            $it,
            'contactDelete',
            static fn (RegistroItClient $c) => $c->contactDelete('mr0001'),
            'rfc/contact-delete-response.xml',
            ContactDeleteResponse::class,
            '<contact:delete',
        ];

        $eu = EuridClient::class;
        yield 'EuridClient::domainCheck' => [
            $eu,
            'domainCheck',
            static fn (EuridClient $c) => $c->domainCheck(['europa']),
            'eurid/domain-check-locked-response.xml',
            EuridDomainCheckResponse::class,
            '<domain:check',
        ];
        yield 'EuridClient::domainInfo' => [
            $eu,
            'domainInfo',
            static fn (EuridClient $c) => $c->domainInfo('example.eu'),
            'eurid/domain-info-response.xml',
            EuridDomainInfoResponse::class,
            '<domain:info',
        ];
        yield 'EuridClient::requestTransferCode' => [
            $eu,
            'requestTransferCode',
            static fn (EuridClient $c) => $c->requestTransferCode('somedomain.eu'),
            'eurid/domain-info-transfer-code-response.xml',
            EuridDomainInfoResponse::class,
            '<authInfo:request',
        ];
        yield 'EuridClient::cancelTransferCode' => [
            $eu,
            'cancelTransferCode',
            static fn (EuridClient $c) => $c->cancelTransferCode('somedomain.eu'),
            'eurid/domain-info-response.xml',
            EuridDomainInfoResponse::class,
            '<authInfo:cancel',
        ];
        yield 'EuridClient::domainTransfer' => [
            $eu,
            'domainTransfer',
            static fn (EuridClient $c) => $c->domainTransfer(EuridDomainTransferData::request(
                'somedomain.eu',
                'XXXX-3UGP-67RG-FNV9',
                'c253',
                'c252',
                ['c254'],
            )),
            'eurid/domain-transfer-approved-response.xml',
            EuridDomainTransferResponse::class,
            '<domain-ext:request',
        ];
        yield 'EuridClient::domainCreate' => [
            $eu,
            'domainCreate',
            static fn (EuridClient $c) => $c->domainCreate(self::euridDomainData()),
            'eurid/domain-create-response.xml',
            DomainCreateResponse::class,
            '<domain:create',
        ];
        yield 'EuridClient::domainDelete' => [
            $eu,
            'domainDelete',
            static fn (EuridClient $c) => $c->domainDelete(EuridDomainDeleteData::scheduled(
                'example.eu',
                new \DateTimeImmutable('2027-01-15T00:00:00Z'),
            )),
            'eurid/domain-delete-scheduled-response.xml',
            EuridDomainDeleteResponse::class,
            '<domain-ext:schedule',
        ];
        yield 'EuridClient::domainUpdate' => [
            $eu,
            'domainUpdate',
            static fn (EuridClient $c) => $c->domainUpdate(self::euridDomainUpdateData()),
            'eurid/domain-update-response.xml',
            DomainUpdateResponse::class,
            '<domain:update',
        ];
        yield 'EuridClient::domainRenew' => [
            $eu,
            'domainRenew',
            static fn (EuridClient $c) => $c->domainRenew(self::renewData('somedomain.eu')),
            'eurid/domain-renew-deletion-removed-response.xml',
            EuridDomainRenewResponse::class,
            '<domain:renew',
        ];
        yield 'EuridClient::contactInfo' => [
            $eu,
            'contactInfo',
            static fn (EuridClient $c) => $c->contactInfo('c123'),
            'eurid/contact-info-registrant-response.xml',
            EuridContactInfoResponse::class,
            '<contact:info',
        ];
        yield 'EuridClient::contactCreate' => [
            $eu,
            'contactCreate',
            static fn (EuridClient $c) => $c->contactCreate(self::euridContactData(EuridContactType::Registrant)),
            'eurid/contact-create-response.xml',
            ContactCreateResponse::class,
            '<contact-ext:create',
        ];
        yield 'EuridClient::contactUpdate' => [
            $eu,
            'contactUpdate',
            static fn (EuridClient $c) => $c->contactUpdate(new EuridContactUpdateData(self::contactUpdateData('c1'))),
            'eurid/contact-update-response.xml',
            ContactUpdateResponse::class,
            '<contact:update',
        ];
        yield 'EuridClient::contactDelete' => [
            $eu,
            'contactDelete',
            static fn (EuridClient $c) => $c->contactDelete('c123'),
            'rfc/contact-delete-response.xml',
            ContactDeleteResponse::class,
            '<contact:delete',
        ];
        yield 'EuridClient::getCredit' => [
            $eu,
            'getCredit',
            static fn (EuridClient $c) => $c->getCredit(),
            'eurid/registrar-finance-prepayment-response.xml',
            EuridRegistrarFinanceResponse::class,
            '<registrar:info',
        ];
        yield 'EuridClient::getHitPoints' => [
            $eu,
            'getHitPoints',
            static fn (EuridClient $c) => $c->getHitPoints(),
            'eurid/registrar-hit-points-response.xml',
            EuridHitPointsResponse::class,
            '<registrar:info',
        ];
        yield 'EuridClient::getRegistrationLimit' => [
            $eu,
            'getRegistrationLimit',
            static fn (EuridClient $c) => $c->getRegistrationLimit(),
            'eurid/registration-limit-response.xml',
            EuridRegistrationLimitResponse::class,
            '<registrar:info',
        ];
        yield 'EuridClient::dnsQualityInfo' => [
            $eu,
            'dnsQualityInfo',
            static fn (EuridClient $c) => $c->dnsQualityInfo('somedomain.eu'),
            'eurid/dns-quality-response.xml',
            EuridDnsQualityResponse::class,
            '<dnsQuality:info',
        ];
        yield 'EuridClient::dnssecEligibilityInfo' => [
            $eu,
            'dnssecEligibilityInfo',
            static fn (EuridClient $c) => $c->dnssecEligibilityInfo('somedomain.eu'),
            'eurid/dnssec-eligibility-response.xml',
            EuridDnssecEligibilityResponse::class,
            '<dnssecEligibility:info',
        ];
        yield 'EuridClient::nsgroupCheck' => [
            $eu,
            'nsgroupCheck',
            static fn (EuridClient $c) => $c->nsgroupCheck(['my-ns-group']),
            'eurid/nsgroup-check-response.xml',
            EuridGroupCheckResponse::class,
            '<nsgroup:check',
        ];
        yield 'EuridClient::nsgroupCreate' => [
            $eu,
            'nsgroupCreate',
            static fn (EuridClient $c) => $c->nsgroupCreate('nsg-1', ['ns1.example.eu']),
            'eurid/nsgroup-create-response.xml',
            EuridGroupResponse::class,
            '<nsgroup:create',
        ];
        yield 'EuridClient::nsgroupInfo' => [
            $eu,
            'nsgroupInfo',
            static fn (EuridClient $c) => $c->nsgroupInfo('nsgroup-1349428719'),
            'eurid/nsgroup-info-response.xml',
            EuridNsgroupInfoResponse::class,
            '<nsgroup:info',
        ];
        yield 'EuridClient::nsgroupUpdate' => [
            $eu,
            'nsgroupUpdate',
            static fn (EuridClient $c) => $c->nsgroupUpdate('nsg-1', ['ns2.example.eu']),
            'eurid/nsgroup-create-response.xml',
            EuridGroupResponse::class,
            '<nsgroup:update',
        ];
        yield 'EuridClient::nsgroupDelete' => [
            $eu,
            'nsgroupDelete',
            static fn (EuridClient $c) => $c->nsgroupDelete('nsg-1'),
            'eurid/nsgroup-create-response.xml',
            EuridGroupResponse::class,
            '<nsgroup:delete',
        ];
        yield 'EuridClient::keygroupCheck' => [
            $eu,
            'keygroupCheck',
            static fn (EuridClient $c) => $c->keygroupCheck(['keygroup-135089830472']),
            'eurid/keygroup-check-response.xml',
            EuridGroupCheckResponse::class,
            '<keygroup:check',
        ];
        yield 'EuridClient::keygroupCreate' => [
            $eu,
            'keygroupCreate',
            static fn (EuridClient $c) => $c->keygroupCreate('kg-1', [new KeyData(257, 3, 13, 'AwEAAQ==')]),
            'eurid/nsgroup-create-response.xml',
            EuridGroupResponse::class,
            '<keygroup:create',
        ];
        yield 'EuridClient::keygroupInfo' => [
            $eu,
            'keygroupInfo',
            static fn (EuridClient $c) => $c->keygroupInfo('keygroup-1350898304165'),
            'eurid/keygroup-info-response.xml',
            EuridKeygroupInfoResponse::class,
            '<keygroup:info',
        ];
        yield 'EuridClient::keygroupUpdate' => [
            $eu,
            'keygroupUpdate',
            static fn (EuridClient $c) => $c->keygroupUpdate('kg-1', []),
            'eurid/nsgroup-create-response.xml',
            EuridGroupResponse::class,
            '<keygroup:update',
        ];
        yield 'EuridClient::keygroupDelete' => [
            $eu,
            'keygroupDelete',
            static fn (EuridClient $c) => $c->keygroupDelete('kg-1'),
            'eurid/nsgroup-create-response.xml',
            EuridGroupResponse::class,
            '<keygroup:delete',
        ];
        yield 'EuridClient::pollEurid' => [
            $eu,
            'pollEurid',
            static fn (EuridClient $c) => $c->pollEurid(),
            'eurid/poll-legal-suspended-response.xml',
            EuridPollResponse::class,
            '<poll op="req"',
        ];

        $itCom = ItComClient::class;
        yield 'ItComClient::domainCheck' => [
            $itCom,
            'domainCheck',
            static fn (ItComClient $c) => $c->domainCheck(new ItComDomainCheckData(['example.it.com'])),
            'it-com/domain-check-fee-response.xml',
            ItComDomainCheckResponse::class,
            '<domain:check',
        ];
        yield 'ItComClient::domainInfo' => [
            $itCom,
            'domainInfo',
            static fn (ItComClient $c) => $c->domainInfo('example.it.com'),
            'it-com/domain-info-secdns-response.xml',
            ItComDomainInfoResponse::class,
            '<domain:info',
        ];
        yield 'ItComClient::domainCreate' => [
            $itCom,
            'domainCreate',
            static fn (ItComClient $c) => $c->domainCreate(new ItComDomainCreateData(self::itComDomainData())),
            'it-com/domain-create-fee-response.xml',
            ItComDomainCreateResponse::class,
            '<domain:create',
        ];
        yield 'ItComClient::domainUpdate' => [
            $itCom,
            'domainUpdate',
            static fn (ItComClient $c) => $c->domainUpdate(
                new ItComDomainUpdateData(self::domainUpdateData('a.it.com')),
            ),
            'rfc/domain-update-response.xml',
            ItComDomainUpdateResponse::class,
            '<domain:update',
        ];
        $itComCases = [
            [
                'contactCheck',
                static fn (ItComClient $c) => $c->contactCheck(['IT.COM-REG1']),
                'contact-check-available-response.xml',
                ContactCheckResponse::class,
                '<contact:check',
            ],
            [
                'contactInfo',
                static fn (ItComClient $c) => $c->contactInfo('IT.COM-BILLING132'),
                'contact-info-response.xml',
                ContactInfoResponse::class,
                '<contact:info',
            ],
            [
                'contactCreate',
                static fn (ItComClient $c) => $c->contactCreate(self::itComContactData()),
                'contact-create-response.xml',
                ContactCreateResponse::class,
                '<contact:create',
            ],
            [
                'contactUpdate',
                static fn (ItComClient $c) => $c->contactUpdate(self::contactUpdateData('c1')),
                'contact-update-response.xml',
                ContactUpdateResponse::class,
                '<contact:update',
            ],
            [
                'contactDelete',
                static fn (ItComClient $c) => $c->contactDelete('c1'),
                'contact-delete-response.xml',
                ContactDeleteResponse::class,
                '<contact:delete',
            ],
            [
                'hostCheck',
                static fn (ItComClient $c) => $c->hostCheck(['ns1.dn.it.com']),
                'host-check-unavailable-response.xml',
                HostCheckResponse::class,
                '<host:check',
            ],
            [
                'hostInfo',
                static fn (ItComClient $c) => $c->hostInfo('ns1.example.it.com'),
                'host-info-response.xml',
                HostInfoResponse::class,
                '<host:info',
            ],
            [
                'hostCreate',
                static fn (ItComClient $c) => $c->hostCreate(new HostCreateData('ns1.example.net')),
                'host-create-response.xml',
                HostCreateResponse::class,
                '<host:create',
            ],
            [
                'hostUpdate',
                static fn (ItComClient $c) => $c->hostUpdate(
                    new HostUpdateData('ns1.example.net', addStatuses: [HostStatus::ClientDeleteProhibited]),
                ),
                'host-update-response.xml',
                HostUpdateResponse::class,
                '<host:update',
            ],
            [
                'hostDelete',
                static fn (ItComClient $c) => $c->hostDelete('ns1.example.net'),
                'host-delete-response.xml',
                HostDeleteResponse::class,
                '<host:delete',
            ],
            [
                'poll',
                static fn (ItComClient $c) => $c->poll(),
                'poll-req-transfer-response.xml',
                PollResponse::class,
                '<poll op="req"',
            ],
        ];
        foreach ($itComCases as [$method, $call, $fixture, $responseClass, $element]) {
            yield 'ItComClient::' . $method => [$itCom, $method, $call, 'it-com/' . $fixture, $responseClass, $element];
        }
        yield 'ItComClient::removeTransferCode' => [
            $itCom,
            'removeTransferCode',
            static fn (ItComClient $c) => $c->removeTransferCode('a.it.com'),
            'rfc/domain-update-response.xml',
            ItComDomainUpdateResponse::class,
            '<domain:null/>',
        ];
        yield 'ItComClient::domainRestore' => [
            $itCom,
            'domainRestore',
            static fn (ItComClient $c) => $c->domainRestore(new ItComDomainRestoreData('example.it.com')),
            'it-com/domain-restore-response.xml',
            ItComDomainRestoreResponse::class,
            '<rgp:restore',
        ];
        yield 'ItComClient::domainRenew' => [
            $itCom,
            'domainRenew',
            static fn (ItComClient $c) => $c->domainRenew(new ItComDomainRenewData(self::renewData('example.it.com'))),
            'rfc/domain-renew-response.xml',
            ItComDomainRenewResponse::class,
            '<domain:renew',
        ];
        yield 'ItComClient::domainTransfer' => [
            $itCom,
            'domainTransfer',
            static fn (ItComClient $c) => $c->domainTransfer(new ItComDomainTransferData(self::transferData('a.it'))),
            'rfc/domain-transfer-request-response.xml',
            ItComDomainTransferResponse::class,
            '<domain:transfer',
        ];
        yield 'ItComClient::domainDelete' => [
            $itCom,
            'domainDelete',
            static fn (ItComClient $c) => $c->domainDelete('example.it.com'),
            'rfc/domain-delete-response.xml',
            ItComDomainDeleteResponse::class,
            '<domain:delete',
        ];
    }

    /**
     * @param class-string<AbstractEppClient>           $clientClass
     * @param class-string<ResponseInterface> $responseClass
     */
    #[DataProvider('typedMethods')]
    public function testTypedMethodSendsItsCommandAndReturnsItsResponse(
        string $clientClass,
        string $method,
        \Closure $call,
        string $fixture,
        string $responseClass,
        string $element,
    ): void {
        $history = [];
        $client  = self::client($clientClass, [self::fixture($fixture)], $history);

        $response = $call($client);

        self::assertInstanceOf($responseClass, $response);
        self::assertSame(self::resultCodeOf($fixture), $response->getResultCode());
        self::assertCount(2, $history, 'Login, then the command.');
        self::assertStringContainsString($element, (string) $history[1]['request']->getBody());
    }

    /**
     * Every public typed method of every client has a case above. Helpers that send more than one
     * command are tested on their own.
     */
    public function testEveryTypedMethodIsCovered(): void
    {
        $covered = [
            RegistroItClient::class . '::processPollQueue', // ItPollQueueTest
            RegistroItClient::class . '::getCredit', // ItCreditTest
            EppClient::class . '::overTls', // ItComLoginSecTest, TcpSessionTest
            ItComClient::class . '::overTls', // ItComLoginSecTest
            ItComClient::class . '::setTransferCode', // ItComSecureAuthInfoTest
        ];
        foreach (self::typedMethods() as [$clientClass, $method]) {
            $covered[] = $clientClass . '::' . $method;
        }

        $missing = [];
        $clients = [
            EppClient::class,
            RegistroItClient::class,
            RegistroItDeletedClient::class,
            EuridClient::class,
            ItComClient::class,
        ];
        foreach ($clients as $clientClass) {
            foreach ((new \ReflectionClass($clientClass))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() === $clientClass && !$method->isConstructor()) {
                    $missing[] = $clientClass . '::' . $method->getName();
                }
            }
        }

        self::assertSame([], array_values(array_diff($missing, $covered)));
    }

    public function testExecuteReturnsTheResponseOfTheCommand(): void
    {
        $history = [];
        $client  = self::client(EppClient::class, [self::fixture('rfc/poll-req-response-message.xml')], $history);

        $response = $client->poll(PollOp::Req);

        self::assertInstanceOf(PollResponse::class, $response);
        self::assertSame(1301, $response->resultCode);
        self::assertSame('ABC-12348', $response->clTRID);
        self::assertSame('54321-XYZ', $response->svTRID);
        self::assertNotNull($response->messageQueue);
        self::assertSame(5, $response->messageQueue->count);
        self::assertSame('12345', $response->messageQueue->id);
        self::assertSame('Transfer requested.', $response->messageQueue->message);
        self::assertSame('2000-06-08', $response->messageQueue->qDate?->format('Y-m-d'));
    }

    public function testPendingResultIsVisible(): void
    {
        $history = [];
        $client  = self::client(EppClient::class, [self::fixture('rfc/domain-delete-response-pending.xml')], $history);

        $response = $client->domainDelete('example.com');

        self::assertSame(1001, $response->getResultCode());
        self::assertTrue($response->isPending());
    }

    /**
     * @return iterable<string, array{class-string<AbstractEppClient>, \Closure, string}>
     */
    public static function rejectedCommands(): iterable
    {
        yield 'Registro.it: generic domain create' => [
            RegistroItClient::class,
            static fn () => new DomainCreate(self::domainCreateData('esempio.it')),
            'use ItDomainCreate',
        ];
        yield 'Registro.it: host create' => [
            RegistroItClient::class,
            static fn () => new HostCreate(new HostCreateData('ns1.esempio.it')),
            'no host objects',
        ];
        yield 'Registro.it: renew' => [
            RegistroItClient::class,
            static fn () => new DomainRenew(self::renewData('esempio.it')),
            'renewed automatically',
        ];
        yield 'Registro.it: EURid command' => [
            RegistroItClient::class,
            static fn () => new EuridContactCreate(self::euridContactData(EuridContactType::Registrant)),
            'belongs to another registry',
        ];
        yield 'EURid: plain delete' => [
            EuridClient::class,
            static fn () => new DomainDelete('example.eu'),
            'deletes the domain immediately; use EuridDomainDelete',
        ];
        yield 'EURid: plain transfer' => [
            EuridClient::class,
            static fn () => new DomainTransfer(
                new DomainTransferData('example.eu', TransferOp::Request, authInfo: 'X'),
            ),
            'use EuridDomainTransfer',
        ];
        yield 'EURid: contact info with authInfo' => [
            EuridClient::class,
            static fn () => new ContactInfo('c123', 'secret'),
            'does not accept an authInfo (2102)',
        ];
        yield 'EURid: renew of 18 months' => [
            EuridClient::class,
            static fn () => new DomainRenew(new DomainRenewData(
                'example.eu',
                new \DateTimeImmutable('2027-04-03'),
                new Period(18, PeriodUnit::Month),
            )),
            'domain renew: the period must be',
        ];
        yield 'EURid: contact check' => [
            EuridClient::class,
            static fn () => new ContactCheck(['c123']),
            'no contact:check',
        ];
        yield '.it.com: Registro.it command' => [
            ItComClient::class,
            static fn () => new ItDomainCreate(self::itDomainData()),
            'belongs to another registry',
        ];
    }

    /**
     * @param class-string<AbstractEppClient>                                       $clientClass
     * @param \Closure(): CommandInterface<ResponseInterface> $command
     */
    #[DataProvider('rejectedCommands')]
    public function testRegistryClientRejectsCommandsBeforeSending(
        string $clientClass,
        \Closure $command,
        string $message,
    ): void {
        $history = [];
        $client  = self::client($clientClass, [], $history);

        $sends = [static fn () => $client->execute($command()), static fn () => $client->executeRaw($command())];
        foreach ($sends as $send) {
            try {
                $send();
                self::fail('InvalidArgumentException expected.');
            } catch (\InvalidArgumentException $e) {
                self::assertStringContainsString($message, $e->getMessage());
            }
        }

        self::assertSame([], $history, 'Nothing was sent.');
    }

    public function testGenericClientSendsGenericCommands(): void
    {
        $history = [];
        $client  = self::client(EppClient::class, [self::fixture('rfc/domain-create-response.xml')], $history);

        self::assertInstanceOf(
            DomainCreateResponse::class,
            $client->execute(new DomainCreate(self::domainCreateData('example.com'))),
        );
    }

    /**
     * Every typed response shares the result, transaction IDs and message queue.
     */
    public function testEveryResponseClassIsAnAbstractResponse(): void
    {
        $root    = dirname(__DIR__, 3) . '/src/Response';
        $missing = [];
        foreach (glob($root . '/*/*Response.php') ?: [] as $file) {
            $class = 'Eppresso\\Response\\' . str_replace('/', '\\', substr($file, strlen($root) + 1, -4));
            if (in_array($class, [GreetingResponse::class, DcpResponse::class], true)) {
                continue; // A <greeting> is not a <response>; DcpResponse is part of it.
            }
            if (!is_subclass_of($class, AbstractResponse::class)) {
                $missing[] = $class;
            }
        }

        self::assertSame([], $missing);
    }

    /**
     * @template T of AbstractEppClient
     * @param class-string<T>                                                    $clientClass
     * @param list<Response>                                                     $responses After the login.
     * @param array<int, array{request: RequestInterface, response: mixed}>      $history
     * @return T
     */
    private static function client(string $clientClass, array $responses, array &$history): AbstractEppClient
    {
        $stack = HandlerStack::create(new MockHandler([new Response(200, [], self::LOGIN_XML), ...$responses]));
        $stack->push(Middleware::history($history));

        return new $clientClass(
            baseUrl:    'https://epp.test.example',
            login:      'registrar',
            password:   'secret123',
            httpClient: new Client(['handler' => $stack]),
        );
    }

    private static function fixture(string $name): Response
    {
        $xml = file_get_contents(self::FIXTURES . $name);
        self::assertIsString($xml);

        return new Response(200, [], $xml);
    }

    private static function resultCodeOf(string $fixture): int
    {
        $xml = file_get_contents(self::FIXTURES . $fixture);
        self::assertIsString($xml);
        self::assertSame(1, preg_match('~<result code="(\d+)"~', $xml, $match));

        return (int) ($match[1] ?? 0);
    }

    /**
     * @param list<string|Nameserver> $nameservers
     */
    private static function domainCreateData(string $name, array $nameservers = ['ns1.example.com']): DomainCreateData
    {
        return new DomainCreateData($name, new Period(1), $nameservers, 'jd1234', authInfo: '2fooBAR');
    }

    private static function domainUpdateData(string $name): DomainUpdateData
    {
        return new DomainUpdateData(name: $name, newAuthInfo: 'NewPass456!');
    }

    private static function contactUpdateData(string $id): ContactUpdateData
    {
        return new ContactUpdateData(id: $id, newEmail: 'info@esempio.it');
    }

    private static function euridDomainUpdateData(): EuridDomainUpdateData
    {
        return new EuridDomainUpdateData(new DomainUpdateData(
            name:           'example.eu',
            addNameservers: [new Nameserver('ns2.example.eu', [new HostAddress('192.0.2.2')])],
        ));
    }

    private static function euridContactData(EuridContactType $type): EuridContactCreateData
    {
        return new EuridContactCreateData(self::contactData('c123'), $type, true, 'en');
    }

    private static function itComContactData(): ContactCreateData
    {
        return new ContactCreateData(
            id:         'IT.COM-B132',
            postalInfo: [new PostalInfo(
                PostalInfoType::Int,
                'User',
                'Company',
                new Address(['Street'], 'City', null, '12345', 'GB'),
            )],
            email:      'user@mail.org',
            voice:      new Phone('+44.123453445665'),
        );
    }

    private static function itComDomainData(): DomainCreateData
    {
        return self::domainCreateData('example.it.com', ['ns1.example.net', 'ns2.example.net']);
    }

    private static function renewData(string $name): DomainRenewData
    {
        return new DomainRenewData($name, new \DateTimeImmutable('2027-04-03'), new Period(1));
    }

    private static function transferData(string $name): DomainTransferData
    {
        return new DomainTransferData($name, TransferOp::Request, new Period(1), '2fooBAR');
    }

    private static function contactData(string $id): ContactCreateData
    {
        return new ContactCreateData(
            id:         $id,
            postalInfo: [new PostalInfo(
                PostalInfoType::Loc,
                'Mario Rossi',
                null,
                new Address(['Via Moruzzi 1'], 'Pisa', 'PI', '56124', 'IT'),
            )],
            email:      'mario.rossi@esempio.it',
            voice:      new Phone('+39.050315'),
        );
    }

    private static function itContactData(): ItContactCreateData
    {
        return new ItContactCreateData(
            self::contactData('mr0001'),
            true,
            new ItRegistrantData('IT', EntityType::ItalianAndForeignNaturalPerson, 'RSSMRA64C14G702Q'),
        );
    }

    private static function itDomainData(): ItDomainCreateData
    {
        return new ItDomainCreateData(new DomainCreateData(
            name:        'esempio.it',
            period:      new Period(1),
            nameservers: [
                new Nameserver('ns1.esempio.it', [new HostAddress('193.205.245.70')]),
                new Nameserver('ns2.esempio.it', [new HostAddress('193.205.245.77')]),
            ],
            registrant:  'mr0001',
            authInfo:    '22fooBAR',
        ));
    }

    private static function euridDomainData(): EuridDomainCreateData
    {
        return new EuridDomainCreateData(new DomainCreateData(
            name:           'example.eu',
            period:         new Period(1),
            nameservers:    [new Nameserver('ns1.example.eu', [new HostAddress('192.0.2.1')])],
            registrant:     'c123',
            techContact:    'c456',
            billingContact: 'c789',
        ));
    }
}
