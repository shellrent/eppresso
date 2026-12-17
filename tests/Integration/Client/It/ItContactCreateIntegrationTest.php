<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client\It;

use Eppresso\Client\RegistroItClient;
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\It\ItContactCreateData;
use Eppresso\Command\Domain\DomainTransfer;
use Eppresso\Command\Domain\DomainUpdate;
use Eppresso\Command\Domain\Dto\DomainTransferData;
use Eppresso\Command\Domain\Dto\DomainUpdateData;
use Eppresso\Enum\ContactType;
use Eppresso\Enum\It\EntityType;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Enum\TransferOp;
use Eppresso\Model\Address;
use Eppresso\Model\ContactReference;
use Eppresso\Model\It\ItRegistrantData;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;
use Eppresso\Response\Contact\ContactCreateResponse;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class ItContactCreateIntegrationTest extends TestCase
{
    private const string LOGIN_SUCCESS_XML = <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <epp xmlns="urn:ietf:params:xml:ns:epp-1.0">
          <response>
            <result code="1000"><msg>Command completed successfully</msg></result>
            <trID><clTRID>login-001</clTRID><svTRID>srv-login-001</svTRID></trID>
          </response>
        </epp>
        XML;

    /**
     * @param array<array{request: \GuzzleHttp\Psr7\Request, response: \GuzzleHttp\Psr7\Response}> $history
     */
    private function buildRegistroItClient(MockHandler $mock, array &$history): RegistroItClient
    {
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));
        $guzzle = new Client(['handler' => $stack, 'http_errors' => false]);

        return new RegistroItClient(
            baseUrl:        'https://epp.nic.it',
            login:          'test-registrar',
            password:       'secret123',
            sessionTimeout: 3600,
            httpClient:     $guzzle,
        );
    }

    private function makeItContactCreateData(
        string $id = 'ITC-REG-001',
        bool $consent = true,
        ?ItRegistrantData $registrant = null,
    ): ItContactCreateData {
        $registrant ??= new ItRegistrantData('IT', EntityType::ItalianAndForeignNaturalPerson, 'RSSMRA64C14G702Q');

        return new ItContactCreateData(
            base: new ContactCreateData(
                id:         $id,
                postalInfo: [
                    new PostalInfo(
                        type: PostalInfoType::Loc,
                        name: 'Mario Rossi',
                        org:  'Mario Rossi',
                        addr: new Address(
                            street: ['Via Roma 1'],
                            city:   'Roma',
                            sp:     'RM',
                            pc:     '00100',
                            cc:     'IT',
                        ),
                    ),
                ],
                email:    'mario@esempio.it',
                voice:    new Phone(number: '+39.0612345678'),
            ),
            consentForPublishing: $consent,
            registrant:           $registrant,
        );
    }

    public function testContactCreateReturnsTypedResponse(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../../fixtures/xml/it/contact-create-response.xml');
        self::assertNotFalse($fixture);

        $history = [];
        $mock    = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildRegistroItClient($mock, $history);

        $response = $client->contactCreate($this->makeItContactCreateData());

        self::assertInstanceOf(ContactCreateResponse::class, $response);
        self::assertSame('MR0001', $response->id);
    }

    public function testContactCreateXmlContainsExtconBlock(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../../fixtures/xml/it/contact-create-response.xml');
        self::assertNotFalse($fixture);

        $history = [];
        $mock    = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildRegistroItClient($mock, $history);

        $registrant = new ItRegistrantData(
            nationalityCode: 'IT',
            entityType:      EntityType::ItalianAndForeignNaturalPerson,
            regCode:         'RSSMRA64C14G702Q',
        );
        $client->contactCreate($this->makeItContactCreateData(registrant: $registrant));

        // Second request (index 1) is the actual command (index 0 is login)
        self::assertCount(2, $history);
        $requestBody = (string) $history[1]['request']->getBody();

        self::assertStringContainsString('extcon:create', $requestBody);
        self::assertStringContainsString('extcon:consentForPublishing', $requestBody);
        self::assertStringContainsString('extcon:registrant', $requestBody);
        self::assertStringContainsString('RSSMRA64C14G702Q', $requestBody);
    }

    public function testContactCreateWithEduItRegistrantHasSchoolCode(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../../fixtures/xml/it/contact-create-response.xml');
        self::assertNotFalse($fixture);

        $history = [];
        $mock    = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildRegistroItClient($mock, $history);

        $registrant = new ItRegistrantData(
            nationalityCode: 'IT',
            entityType:      EntityType::PublicOrganization,
            regCode:         '80231570583',
            schoolCode:      'RMIC8BK005',
        );
        $client->contactCreate($this->makeItContactCreateData(id: 'ITC-EDU-001', registrant: $registrant));

        $requestBody = (string) $history[1]['request']->getBody();
        self::assertStringContainsString('extcon:schoolCode', $requestBody);
        self::assertStringContainsString('RMIC8BK005', $requestBody);
    }

    /**
     * Guidelines v4.0 removed admin and tech contacts: the generic DomainUpdate must not add or
     * remove them on .it, and nothing is sent.
     */
    public function testGenericDomainTransferIsRejectedBeforeSending(): void
    {
        $history = [];
        $client  = $this->buildRegistroItClient(new MockHandler([]), $history);

        try {
            $client->execute(new DomainTransfer(new DomainTransferData('esempio.it', TransferOp::Query)));
            self::fail('InvalidArgumentException expected.');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('ItDomainTransfer', $e->getMessage());
        }

        self::assertSame([], $history);
    }

    public function testGenericDomainUpdateIsRejectedBeforeSending(): void
    {
        $history = [];
        $client  = $this->buildRegistroItClient(new MockHandler([]), $history);

        try {
            $client->execute(new DomainUpdate(new DomainUpdateData(
                name: 'esempio.it',
                addContacts: [new ContactReference('ITC-TCH-002', ContactType::Tech)],
            )));
            self::fail('InvalidArgumentException expected.');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('ItDomainUpdate', $e->getMessage());
        }

        self::assertSame([], $history);
    }
}
