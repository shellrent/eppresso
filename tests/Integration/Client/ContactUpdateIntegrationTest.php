<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client;

use Eppresso\Client\EppClient;
use Eppresso\Command\Contact\ContactUpdate;
use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Enum\ContactStatus;
use Eppresso\Response\Contact\ContactUpdateResponse;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class ContactUpdateIntegrationTest extends TestCase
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

    public function testContactUpdateSucceeds(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../fixtures/xml/rfc/contact-update-response.xml');
        self::assertNotFalse($fixture);

        $mock   = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildClient($mock);

        $command = new ContactUpdate(new ContactUpdateData(
            id:          'sh8013',
            addStatuses: [ContactStatus::ClientDeleteProhibited],
            newEmail:    'jdoe2@example.com',
        ));

        $response = $client->execute($command);

        self::assertInstanceOf(ContactUpdateResponse::class, $response);
        self::assertSame(1000, $response->resultCode);
        self::assertSame('ABC-12345', $response->clTRID);
    }
}
