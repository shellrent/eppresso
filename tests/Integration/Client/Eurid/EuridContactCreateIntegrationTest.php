<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client\Eurid;

use Eppresso\Client\EuridClient;
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactCreateData;
use Eppresso\Enum\Eurid\EuridContactType;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;
use Eppresso\Response\Contact\ContactCreateResponse;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class EuridContactCreateIntegrationTest extends TestCase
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
    private function buildEuridClient(MockHandler $mock, array &$history): EuridClient
    {
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));
        $guzzle = new Client(['handler' => $stack, 'http_errors' => false]);

        return new EuridClient(
            baseUrl:        'https://epp.eurid.eu',
            login:          'test-registrar',
            password:       'secret123',
            sessionTimeout: 3600,
            httpClient:     $guzzle,
        );
    }

    private function makeRegistrantData(): EuridContactCreateData
    {
        return new EuridContactCreateData(
            base: new ContactCreateData(
                id:         'c001',
                postalInfo: [
                    new PostalInfo(
                        type: PostalInfoType::Loc,
                        name: 'Jan De Smet',
                        org:  null,
                        addr: new Address(
                            street: ['Rue de la Loi 1'],
                            city:   'Brussels',
                            sp:     null,
                            pc:     '1000',
                            cc:     'BE',
                        ),
                    ),
                ],
                email:    'jan@example.eu',
                voice:    new Phone(number: '+32.22345678'),
            ),
            type:                 EuridContactType::Registrant,
            naturalPerson:        true,
            lang:                 'nl',
            countryOfCitizenship: 'BE',
        );
    }

    public function testContactCreateReturnsTypedResponse(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../../fixtures/xml/eurid/contact-create-response.xml');
        self::assertNotFalse($fixture);

        $history = [];
        $mock    = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildEuridClient($mock, $history);

        $response = $client->contactCreate($this->makeRegistrantData());

        self::assertInstanceOf(ContactCreateResponse::class, $response);
        self::assertSame('c4382948', $response->id);
    }

    public function testContactCreateXmlContainsContactExtCreate(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../../fixtures/xml/eurid/contact-create-response.xml');
        self::assertNotFalse($fixture);

        $history = [];
        $mock    = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildEuridClient($mock, $history);

        $client->contactCreate($this->makeRegistrantData());

        self::assertCount(2, $history);
        $requestBody = (string) $history[1]['request']->getBody();

        self::assertStringContainsString('contact-ext:create', $requestBody);
        self::assertStringContainsString('contact-ext:type', $requestBody);
        self::assertStringContainsString('registrant', $requestBody);
        self::assertStringContainsString('contact-ext:naturalPerson', $requestBody);
        self::assertStringContainsString('contact-ext:lang', $requestBody);
    }

    public function testContactCreateForTechHasCorrectType(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../../fixtures/xml/eurid/contact-create-response.xml');
        self::assertNotFalse($fixture);

        $history = [];
        $mock    = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildEuridClient($mock, $history);

        $data = new EuridContactCreateData(
            base: new ContactCreateData(
                id:         'c002',
                postalInfo: [
                    new PostalInfo(
                        type: PostalInfoType::Loc,
                        name: 'Tech Corp NV',
                        org:  'Tech Corp NV',
                        addr: new Address(street: ['Street 1'], city: 'Gent', sp: null, pc: '9000', cc: 'BE'),
                    ),
                ],
                email:    'tech@techcorp.eu',
                voice:    new Phone(number: '+32.92345678'),
            ),
            type:          EuridContactType::Tech,
            naturalPerson: false,
            lang:          'fr',
            vat:           'BE0999999999',
        );
        $client->contactCreate($data);

        $requestBody = (string) $history[1]['request']->getBody();
        self::assertStringContainsString('tech', $requestBody);
        self::assertStringContainsString('contact-ext:vat', $requestBody);
        self::assertStringContainsString('BE0999999999', $requestBody);
    }
}
