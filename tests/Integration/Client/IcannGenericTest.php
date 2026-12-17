<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client;

use Eppresso\Client\EppClient;
use Eppresso\Client\Profile\VerisignProfile;
use Eppresso\Client\VerisignClient;
use Eppresso\Command\ClTrid\ClTridGeneratorInterface;
use Eppresso\Command\ClTrid\UuidClTridGenerator;
use Eppresso\Command\Contact\ContactInfo;
use Eppresso\Command\Contact\ContactUpdate;
use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Command\Contact\Dto\It\ItContactUpdateData;
use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Command\Domain\DomainCreate;
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCreateData;
use Eppresso\Command\Extension\FeeCheckExtension;
use Eppresso\Command\Extension\IdnLangExtension;
use Eppresso\Command\Extension\NamestoreExtension;
use Eppresso\Enum\ContactType;
use Eppresso\Enum\FeeCommandName;
use Eppresso\Enum\TransferStatus;
use Eppresso\Model\Fee\FeeCheckCommand;
use Eppresso\Model\Period;
use Eppresso\Model\Phone;
use Eppresso\Response\Session\PollResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\Namespace\VerisignNamespaces;
use Eppresso\Xml\XmlParser;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * The generic client for ICANN gTLDs: RFC conformance, extensions, clTRID generator,
 * typed poll and the Verisign profile.
 */
final class IcannGenericTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../fixtures/xml/';

    /** @var array<int, array{request: RequestInterface, response: mixed}> */
    private array $history = [];

    public function testTheRegistrantIsNotAContactType(): void
    {
        self::assertSame(['admin', 'tech', 'billing'], array_column(ContactType::cases(), 'value'));
    }

    public function testACreateWithoutContacts(): void
    {
        $xml = (new DomainCreate(new DomainCreateData('example.com', new Period(1), [])))->toXml();

        self::assertStringNotContainsString('domain:registrant', $xml);
        self::assertStringNotContainsString('domain:contact', $xml);
    }

    public function testTheCcTldsStillRequireARegistrant(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('needs a registrant (2003)');

        new ItComDomainCreateData(new DomainCreateData('example.it.com', new Period(1), []));
    }

    public function testRemovingVoiceFaxAndOrg(): void
    {
        $xml = (new ContactUpdate(new ContactUpdateData('sh8013', removeVoice: true, removeFax: true)))->toXml();

        self::assertStringContainsString('<contact:chg><contact:voice/><contact:fax/></contact:chg>', $xml);
    }

    public function testRemovalConflictsAndCcTlds(): void
    {
        $failures = 0;
        $invalid  = [
            static fn () => new ContactUpdateData('c1', newVoice: new Phone('+39.050315'), removeVoice: true),
            static fn () => new ContactUpdateData('c1', removeOrg: true),
            static fn () => new ItContactUpdateData(new ContactUpdateData('c1', removeFax: true)),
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

    public function testTheClTridGenerator(): void
    {
        $client = $this->client(EppClient::class, [self::fixture('rfc/domain-check-response.xml')]);
        $client->useClTridGenerator(new UuidClTridGenerator('SHELLRENT-'));

        $client->domainCheck(['example.com']);

        self::assertMatchesRegularExpression('~<clTRID>SHELLRENT-[0-9a-f-]{36}</clTRID>~', $this->sent(0), 'login');
        self::assertMatchesRegularExpression('~<clTRID>SHELLRENT-[0-9a-f-]{36}</clTRID>~', $this->sent(1));
    }

    public function testAClTridAlreadyReadIsKept(): void
    {
        $command = new ContactInfo('sh8013');
        $clTRID  = $command->getClTRID();
        $command->assignClTRID(new class implements ClTridGeneratorInterface {
            public function generate(): string
            {
                return 'OTHER-1';
            }
        });

        self::assertSame($clTRID, $command->getClTRID());
    }

    public function testAnInvalidPrefixIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new UuidClTridGenerator(str_repeat('x', 29));
    }

    public function testExtensionsOnTheGenericClientAndTheirResponse(): void
    {
        $client = $this->client(EppClient::class, [self::fixture('rfc/domain-check-fee-response.xml')]);

        $response = $client->domainCheck(
            ['example.com'],
            new FeeCheckExtension([new FeeCheckCommand(FeeCommandName::Create, new Period(2))], 'USD'),
        );

        self::assertStringContainsString('<fee:check', $this->sent(1));
        self::assertSame('10.00', $response->fee?->resultFor('example.com')?->commands[0]->total());
    }

    public function testTheDeclaredServices(): void
    {
        $client = $this->client(EppClient::class, []);

        self::assertSame(
            ['objURIs' => [RfcNamespaces::DOMAIN, RfcNamespaces::CONTACT, RfcNamespaces::HOST], 'extURIs' => []],
            $client->declaredServices(),
        );
    }

    public function testVerisignAddsTheSubProductOfTheTld(): void
    {
        $client = $this->client(VerisignClient::class, [
            self::fixture('rfc/domain-check-response.xml'),
            self::fixture('rfc/contact-info-response.xml'),
            self::fixture('rfc/domain-create-response.xml'),
        ]);

        $client->domainCheck(['example.net', 'other.net']);
        $client->contactInfo('sh8013');
        $client->domainCreate(
            new DomainCreateData('xn--bcher-kva.com', new Period(1), []),
            new IdnLangExtension('GER'),
        );

        $login = $this->sent(0);
        self::assertStringContainsString(VerisignNamespaces::NAMESTORE_EXT, $login);
        self::assertStringContainsString(VerisignNamespaces::IDN_LANG, $login);
        self::assertStringContainsString('<namestoreExt:subProduct>dotNET</namestoreExt:subProduct>', $this->sent(1));
        self::assertStringContainsString('<namestoreExt:subProduct>dotCOM</namestoreExt:subProduct>', $this->sent(2));
        $create = $this->sent(3);
        self::assertStringContainsString(
            '<idnLang:tag xmlns:idnLang="' . VerisignNamespaces::IDN_LANG . '">GER</idnLang:tag>',
            $create,
        );
        self::assertStringContainsString('<namestoreExt:subProduct>dotCOM</namestoreExt:subProduct>', $create);
        self::assertStringNotContainsString('domain:registrant', $create);
    }

    public function testVerisignKeepsAnExplicitSubProduct(): void
    {
        $profile = new VerisignProfile();
        $command = (new DomainCheck(['example.tv']))->withExtension(new NamestoreExtension('dotTV-TEST'));

        self::assertSame([], array_filter(
            $profile->requestExtensions($command),
            static fn ($e) => !$command->hasExtension($e->namespace()),
        ));
    }

    public function testVerisignRefusesMixedTlds(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('one TLD');

        (new VerisignProfile())->requestExtensions(new DomainCheck(['example.com', 'example.net']));
    }

    public function testThePendingActionsAndTransfersOfThePoll(): void
    {
        $domain   = PollResponse::fromXmlParser($this->parser('rfc/poll-domain-pan-response.xml'));
        $contact  = PollResponse::fromXmlParser($this->parser('rfc/poll-contact-pan-response.xml'));
        $transfer = PollResponse::fromXmlParser($this->parser('rfc/poll-req-response-message.xml'));

        self::assertNotNull($domain->pendingAction);
        self::assertSame('domain', $domain->pendingAction->object);
        self::assertSame('example.com', $domain->pendingAction->id);
        self::assertTrue($domain->pendingAction->approved);
        self::assertSame('ABC-12345', $domain->pendingAction->clTRID);
        self::assertSame('54321-XYZ', $domain->pendingAction->svTRID);
        self::assertNotNull($contact->pendingAction);
        self::assertSame('contact', $contact->pendingAction->object);
        self::assertSame('sh8013', $contact->pendingAction->id);
        self::assertSame(TransferStatus::Pending, $transfer->transfer?->trStatus);
        self::assertNull($transfer->pendingAction);
    }

    public function testAnUnreadablePayloadStaysInMsgData(): void
    {
        $xml = (string) file_get_contents(self::FIXTURES . 'rfc/poll-domain-pan-response.xml');

        $response = PollResponse::fromXmlParser(new XmlParser(str_replace('paResult="1"', 'paResult="maybe"', $xml)));

        self::assertNull($response->pendingAction);
        self::assertNotNull($response->msgData);
    }

    /**
     * @template T of EppClient
     * @param class-string<T> $clientClass
     * @param list<Response>  $responses After the login.
     * @return T
     */
    private function client(string $clientClass, array $responses): EppClient
    {
        $login = new Response(200, [], '<?xml version="1.0" encoding="UTF-8"?>'
            . '<epp xmlns="urn:ietf:params:xml:ns:epp-1.0"><response><result code="1000"><msg>ok</msg></result>'
            . '<trID><svTRID>sv-login</svTRID></trID></response></epp>');
        $stack = HandlerStack::create(new MockHandler([$login, ...$responses]));
        $stack->push(Middleware::history($this->history));

        return new $clientClass(
            baseUrl:    'https://epp.test.example',
            login:      'registrar',
            password:   'secret123',
            httpClient: new Client(['handler' => $stack]),
        );
    }

    private function sent(int $index): string
    {
        return (string) $this->history[$index]['request']->getBody();
    }

    private function parser(string $fixture): XmlParser
    {
        return new XmlParser((string) file_get_contents(self::FIXTURES . $fixture));
    }

    private static function fixture(string $name): Response
    {
        return new Response(200, [], (string) file_get_contents(self::FIXTURES . $name));
    }
}
