<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client;

use Eppresso\Client\EppClient;
use Eppresso\Command\Contact\ContactCreate;
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;
use Eppresso\Response\Contact\ContactCreateResponse;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class ContactCreateIntegrationTest extends TestCase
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

    private function buildClient(MockHandler $mock): EppClient
    {
        $stack  = HandlerStack::create($mock);
        $guzzle = new Client(['handler' => $stack, 'http_errors' => false]);

        return new EppClient(
            baseUrl:        'https://epp.test.example',
            login:          'test-registrar',
            password:       'secret123',
            sessionTimeout: 3600,
            httpClient:     $guzzle,
        );
    }

    public function testContactCreateReturnsTypedResponse(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../fixtures/xml/rfc/contact-create-response.xml');
        self::assertNotFalse($fixture);

        $mock   = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildClient($mock);

        $command = new ContactCreate(new ContactCreateData(
            id:         'sh8013',
            postalInfo: [
                new PostalInfo(
                    type: PostalInfoType::Int,
                    name: 'John Doe',
                    org:  'Example Inc.',
                    addr: new Address(
                        street: ['123 Example Dr.', 'Suite 100'],
                        city:   'Dulles',
                        sp:     'VA',
                        pc:     '20166-6503',
                        cc:     'US',
                    ),
                ),
            ],
            email:    'jdoe@example.com',
            voice:    new Phone(number: '+1.7035555555', ext: '1234'),
            fax:      new Phone(number: '+1.7035555556'),
            authInfo: '2fooBAR',
        ));

        $response = $client->execute($command);

        self::assertInstanceOf(ContactCreateResponse::class, $response);
        self::assertSame('sh8013', $response->id);
        self::assertInstanceOf(\DateTimeImmutable::class, $response->crDate);
        self::assertSame('1999-04-03', $response->crDate->format('Y-m-d'));
    }
}
