<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client;

use Eppresso\Client\EppClient;
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppOutcomeUnknownException;
use Eppresso\Model\Period;
use Eppresso\Tests\Support\Log\ArrayLogger;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * Transport failures reach the caller classified: not sent, or outcome unknown (ADR 0001).
 */
final class TransportFailureTest extends TestCase
{
    private const string LOGIN = '<?xml version="1.0" encoding="UTF-8"?><epp xmlns="urn:ietf:params:xml:ns:epp-1.0">'
        . '<response><result code="1000"><msg>ok</msg></result><trID><svTRID>sv</svTRID></trID></response></epp>';

    public function testAFailureAfterSendingIsAnUnknownOutcomeWithTheClTRID(): void
    {
        $logger = new ArrayLogger();
        $client = $this->client([new Response(200, [], self::LOGIN), new Response(504, [], 'Timeout')], $logger);

        try {
            $client->domainCreate(
                new DomainCreateData('example.com', new Period(1), ['ns1.example.com'], 'jd1234', authInfo: 'Abc-1234'),
            );
            self::fail('EppOutcomeUnknownException expected.');
        } catch (EppOutcomeUnknownException $e) {
            self::assertSame('domain:create', $e->command);
            self::assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', (string) $e->clTRID);
            self::assertSame(504, $e->statusCode);
        }

        $error = $logger->at(LogLevel::ERROR)[0];
        self::assertSame('unknown', $error['context']['outcome']);
        self::assertSame('domain:create', $error['context']['command']);
    }

    public function testAFailureBeforeSendingIsAPlainConnectionError(): void
    {
        $logger = new ArrayLogger();
        $client = $this->client([new Response(200, [], self::LOGIN), new Response(404, [], 'Not Found')], $logger);

        try {
            $client->domainCheck(['example.com']);
            self::fail('EppConnectionException expected.');
        } catch (EppConnectionException $e) {
            self::assertNotInstanceOf(EppOutcomeUnknownException::class, $e);
            self::assertSame(404, $e->statusCode);
        }

        self::assertSame('not sent', $logger->at(LogLevel::ERROR)[0]['context']['outcome']);
    }

    /**
     * @param list<Response> $responses
     */
    private function client(array $responses, ArrayLogger $logger): EppClient
    {
        return new EppClient(
            baseUrl:    'https://epp.test.example',
            login:      'registrar',
            password:   'secret123',
            httpClient: new Client(['handler' => HandlerStack::create(new MockHandler($responses))]),
            logger:     $logger,
        );
    }
}
