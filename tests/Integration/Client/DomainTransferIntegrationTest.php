<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client;

use Eppresso\Client\EppClient;
use Eppresso\Command\Domain\Dto\DomainTransferData;
use Eppresso\Command\Domain\DomainTransfer;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Enum\TransferOp;
use Eppresso\Enum\TransferStatus;
use Eppresso\Model\Period;
use Eppresso\Response\Domain\DomainTransferResponse;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class DomainTransferIntegrationTest extends TestCase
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

    public function testDomainTransferRequestReturnsPendingStatus(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../fixtures/xml/rfc/domain-transfer-request-response.xml');
        self::assertNotFalse($fixture);

        $mock   = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildClient($mock);

        $command = new DomainTransfer(new DomainTransferData(
            name:         'example.com',
            op:           TransferOp::Request,
            period:       new Period(value: 1, unit: PeriodUnit::Year),
            authInfo:     '2fooBAR',
            authInfoRoid: 'JD1234-REP',
        ));

        $response = $client->execute($command);

        self::assertInstanceOf(DomainTransferResponse::class, $response);
        self::assertSame(TransferStatus::Pending, $response->trStatus);
        self::assertSame('example.com', $response->name);
        self::assertSame('ClientX', $response->reID);
        self::assertSame('ClientY', $response->acID);
        self::assertInstanceOf(\DateTimeImmutable::class, $response->exDate);
    }
}
