<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Client\It;

use Eppresso\Client\RegistroItClient;
use Eppresso\Command\Contact\ContactCheck;
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\ItReasonCodeException;
use Eppresso\Log\FileLogger;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

final class RegistroItClientErrorHandlingTest extends TestCase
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

    private function buildRegistroItClient(MockHandler $mock, ?string $errorLog = null): RegistroItClient
    {
        $stack  = HandlerStack::create($mock);
        $guzzle = new Client(['handler' => $stack, 'http_errors' => false]);

        return new RegistroItClient(
            baseUrl:        'https://epp.nic.it',
            login:          'test-registrar',
            password:       'secret123',
            sessionTimeout: 3600,
            httpClient:     $guzzle,
            logger:         $errorLog !== null ? new FileLogger($errorLog, LogLevel::ERROR) : null,
        );
    }

    public function testErrorWithReasonCodeThrowsItReasonCodeException(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../../fixtures/xml/it/error-with-reasoncode.xml');
        self::assertNotFalse($fixture);

        $mock   = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildRegistroItClient($mock);

        try {
            $client->execute(new ContactCheck(['ITC-001']));
            self::fail('Expected ItReasonCodeException to be thrown.');
        } catch (ItReasonCodeException $e) {
            self::assertInstanceOf(ItReasonCodeException::class, $e);
            self::assertSame(8008, $e->reasonCode);
            self::assertSame(2304, $e->resultCode);
            self::assertStringContainsString('clientUpdateProhibited', (string) $e->reason);
        }
    }

    public function testErrorWithoutReasonCodeThrowsEppCommandException(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../../fixtures/xml/it/error-without-reasoncode.xml');
        self::assertNotFalse($fixture);

        $mock   = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildRegistroItClient($mock);

        try {
            $client->execute(new ContactCheck(['ITC-001']));
            self::fail('Expected EppCommandException to be thrown.');
        } catch (ItReasonCodeException $e) {
            self::fail('Should not throw ItReasonCodeException when no reasonCode present.');
        } catch (EppCommandException $e) {
            self::assertSame(2201, $e->resultCode);
        }
    }

    public function testItReasonCodeExceptionInheritsFromEppCommandException(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../../fixtures/xml/it/error-with-reasoncode.xml');
        self::assertNotFalse($fixture);

        $mock   = new MockHandler([
            new Response(200, [], self::LOGIN_SUCCESS_XML),
            new Response(200, [], $fixture),
        ]);
        $client = $this->buildRegistroItClient($mock);

        try {
            $client->execute(new ContactCheck(['ITC-001']));
            self::fail('Expected exception.');
        } catch (EppCommandException $e) {
            // ItReasonCodeException extends EppCommandException — should be caught here too
            self::assertInstanceOf(EppCommandException::class, $e);
        }
    }

    public function testErrorOutputLogsItReasonCodeDetails(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../../../fixtures/xml/it/error-with-reasoncode.xml');
        self::assertNotFalse($fixture);

        $errorPath = tempnam(sys_get_temp_dir(), 'eppresso-it-error-');
        self::assertIsString($errorPath);

        try {
            $mock = new MockHandler([
                new Response(200, [], self::LOGIN_SUCCESS_XML),
                new Response(200, [], $fixture),
            ]);
            $client = $this->buildRegistroItClient($mock, $errorPath);

            try {
                $client->execute(new ContactCheck(['ITC-001']));
                self::fail('Expected ItReasonCodeException to be thrown.');
            } catch (ItReasonCodeException) {
                $errorLog = file_get_contents($errorPath);
                self::assertIsString($errorLog);
                self::assertStringContainsString('"registry":"registro.it"', $errorLog);
                self::assertStringContainsString('"command":"contact:check"', $errorLog);
                self::assertStringContainsString('"resultCode":2304', $errorLog);
                self::assertStringContainsString('"resultMsg":"Object status prohibits operation"', $errorLog);
                self::assertStringContainsString('"reasonCode":8008', $errorLog);
                self::assertStringContainsString('"reasons":["Contact has status clientUpdateProhibited"]', $errorLog);
                self::assertStringContainsString('"svTRID":"a01bcd54-2142-42be-b446-9114add5d966"', $errorLog);
            }
        } finally {
            @unlink($errorPath);
        }
    }
}
