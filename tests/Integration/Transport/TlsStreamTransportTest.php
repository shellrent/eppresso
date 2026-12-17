<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Transport;

use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppOutcomeUnknownException;
use Eppresso\Tests\Support\Tls\LocalEppServer;
use Eppresso\Tests\Support\Tls\TestCertificates;
use Eppresso\Transport\TlsOptions;
use Eppresso\Transport\TlsStreamTransport;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * TlsStreamTransport against a local EPP server over TLS.
 */
final class TlsStreamTransportTest extends TestCase
{
    private static TestCertificates $certificates;

    private ?LocalEppServer $server = null;

    public static function setUpBeforeClass(): void
    {
        self::$certificates = TestCertificates::create();
    }

    public static function tearDownAfterClass(): void
    {
        self::$certificates->remove();
    }

    protected function tearDown(): void
    {
        $this->server?->stop();
    }

    public function testConnectReturnsTheGreeting(): void
    {
        $transport = $this->transport('echo');

        $greeting = $transport->connect();

        self::assertIsString($greeting);
        self::assertStringContainsString('<svID>Test server Città àèé</svID>', $greeting);
        self::assertTrue($transport->isConnected());
        self::assertNull($transport->connect(), 'An open connection has no new greeting.');
    }

    public function testLengthsAreInBytesWithMultibyteContent(): void
    {
        $transport = $this->connected('echo');
        $request   = self::command('<info><contact:info><contact:id>Città àèé ü 中文</contact:id></contact:info></info>');

        $reply = $transport->send($request);

        $expected = sprintf('bytes=%d md5=%s Città', strlen($request), md5($request));
        self::assertStringContainsString($expected, $reply->body);
        self::assertSame(strlen($reply->body) + 4, $reply->context['bytes']);
    }

    public function testLargeMessagesInBothDirections(): void
    {
        $transport = $this->connected('echo');
        $request   = self::command('<check>' . str_repeat('<name>àèìòù-example.eu</name>', 3000) . '</check>');
        self::assertGreaterThan(64 * 1024, strlen($request));

        $echo = $transport->send($request);
        $big  = $transport->send(self::command('<big/>'));

        self::assertStringContainsString('bytes=' . strlen($request), $echo->body);
        self::assertGreaterThan(200 * 1024, strlen($big->body), 'Written by the server in 997-byte fragments.');
        self::assertStringEndsWith('</result></response></epp>', $big->body);
        self::assertTrue($transport->isConnected());
    }

    public function testTls12OnlyServer(): void
    {
        $transport = $this->connected('tls12');
        usleep(100_000);
        self::assertTrue($transport->isConnected());

        $request = self::command('<info><domain:info><domain:name>città.eu</domain:name></domain:info></info>');
        $reply   = $transport->send($request);

        self::assertStringContainsString(sprintf('bytes=%d md5=%s', strlen($request), md5($request)), $reply->body);
    }

    public function testHelloOnTheConnection(): void
    {
        $transport = $this->connected('echo');

        $reply = $transport->send(self::message('<hello/>'));

        self::assertStringContainsString('<greeting>', $reply->body);
    }

    public function testTheServerClosesTheConnectionAfterLogout(): void
    {
        $transport = $this->connected('echo');

        $reply = $transport->send(self::command('<logout/>'));
        usleep(100_000);

        self::assertStringContainsString('code="1500"', $reply->body);
        self::assertFalse($transport->isConnected());
        $this->assertNotSent(fn () => $transport->send(self::message('<hello/>')));
    }

    public function testAConnectionClosedWhileIdleIsDetectedBeforeSending(): void
    {
        $transport = $this->connected('idle-close');
        usleep(300_000);

        $this->assertNotSent(fn () => $transport->send(self::command('<create/>')));
        self::assertFalse($transport->isConnected());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function brokenAnswers(): iterable
    {
        yield 'invalid header' => ['bad-header', 'invalid message length 2'];
        yield 'message over the size limit' => ['huge-header', 'more than the limit'];
        yield 'connection closed without an answer' => ['close-after-request', 'connection closed after 0 of 4 bytes'];
    }

    #[DataProvider('brokenAnswers')]
    public function testABrokenAnswerHasAnUnknownOutcome(string $scenario, string $message): void
    {
        $transport = $this->connected($scenario);

        try {
            $transport->send(self::command('<create/>'));
            self::fail('EppOutcomeUnknownException expected.');
        } catch (EppOutcomeUnknownException $e) {
            self::assertStringContainsString($message, $e->getMessage());
        }

        self::assertFalse($transport->isConnected(), 'The connection is out of step and is closed.');
    }

    public function testReadTimeoutHasAnUnknownOutcome(): void
    {
        $transport = $this->connected('silent', readTimeout: 1.0);
        $start     = microtime(true);

        try {
            $transport->send(self::command('<create/>'));
            self::fail('EppOutcomeUnknownException expected.');
        } catch (EppOutcomeUnknownException $e) {
            self::assertStringContainsString('timed out', $e->getMessage());
        }

        self::assertLessThan(3.0, microtime(true) - $start);
        self::assertFalse($transport->isConnected());
    }

    public function testClientCertificateRequiredAndMissing(): void
    {
        $transport = $this->transport('client-cert');

        $this->assertNotSent(fn () => $transport->connect());
        self::assertFalse($transport->isConnected());
    }

    public function testClientCertificateAccepted(): void
    {
        $transport = $this->transport('client-cert', localCert: self::$certificates->clientPem);

        self::assertStringContainsString('<greeting>', (string) $transport->connect());
        self::assertStringContainsString('code="1000"', $transport->send(self::command('<info/>'))->body);
    }

    public function testTheServerCertificateIsVerified(): void
    {
        $this->server = new LocalEppServer('echo', self::$certificates);
        $untrusted    = new TlsStreamTransport(new TlsOptions('127.0.0.1', $this->server->port, peerName: 'localhost'));

        $this->assertNotSent(fn () => $untrusted->connect());
    }

    public function testTheServerNameIsVerified(): void
    {
        $this->server = new LocalEppServer('echo', self::$certificates);
        $wrongName    = new TlsStreamTransport(new TlsOptions(
            '127.0.0.1',
            $this->server->port,
            peerName: 'epp.example.eu',
            caFile:   self::$certificates->caFile,
        ));

        $this->assertNotSent(fn () => $wrongName->connect());
    }

    public function testConnectionRefused(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::assertNotFalse($socket);
        $name = (string) stream_socket_get_name($socket, false);
        fclose($socket); // the port is now closed
        $port = (int) substr($name, (int) strrpos($name, ':') + 1);

        $transport = new TlsStreamTransport(new TlsOptions('127.0.0.1', $port, connectTimeout: 2));

        $this->assertNotSent(fn () => $transport->connect());
    }

    public function testMessagesOverTheLimitAreNotSent(): void
    {
        $transport = $this->connected('echo', maxMessageSize: 2048);

        $this->assertNotSent(fn () => $transport->send(self::command(str_repeat('<x/>', 1000))));
        self::assertTrue($transport->isConnected(), 'Nothing was written: the connection stays usable.');
    }

    public function testSendingWithoutAConnection(): void
    {
        $transport = new TlsStreamTransport(new TlsOptions('127.0.0.1'));

        $this->assertNotSent(fn () => $transport->send(self::message('<hello/>')));
    }

    /**
     * @return iterable<string, array{\Closure(): TlsOptions, string}>
     */
    public static function invalidOptions(): iterable
    {
        yield 'empty host' => [static fn () => new TlsOptions(''), 'Invalid EPP host'];
        yield 'URL as host' => [static fn () => new TlsOptions('tls://epp.registry.eu'), 'Invalid EPP host'];
        yield 'port' => [static fn () => new TlsOptions('epp.registry.eu', 70000), 'Invalid EPP port'];
        yield 'timeout' => [static fn () => new TlsOptions('epp.registry.eu', readTimeout: 0), 'timeouts'];
        yield 'key without certificate' => [
            static fn () => new TlsOptions('epp.it.com', localKey: '/key.pem'),
            'needs a client certificate',
        ];
        yield 'size limit' => [static fn () => new TlsOptions('epp.it.com', maxMessageSize: 10), 'at least 1024'];
    }

    #[DataProvider('invalidOptions')]
    public function testInvalidOptions(\Closure $options, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $options();
    }

    public function testTlsContext(): void
    {
        $context = (new TlsOptions(
            'epp.it.com',
            localCert: '/cert.pem',
            localKey:   '/key.pem',
            passphrase: 'secret',
        ))->sslContext();

        self::assertTrue($context['verify_peer']);
        self::assertTrue($context['verify_peer_name']);
        self::assertSame('epp.it.com', $context['peer_name']);
        self::assertSame('/cert.pem', $context['local_cert']);
        self::assertSame('/key.pem', $context['local_pk']);
        self::assertSame(TlsOptions::cryptoMethod(), $context['crypto_method']);
        // The CLIENT constants share the client bit: compare the version bits only.
        $older = (STREAM_CRYPTO_METHOD_TLSv1_0_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT)
            & ~STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
        self::assertSame(0, TlsOptions::cryptoMethod() & $older, 'TLS 1.2 at least.');
        self::assertNotSame(0, TlsOptions::cryptoMethod() & STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT);
        self::assertArrayNotHasKey('cafile', $context);
    }

    private function transport(
        string $scenario,
        float $readTimeout = 5.0,
        int $maxMessageSize = 16 * 1024 * 1024,
        ?string $localCert = null,
    ): TlsStreamTransport {
        $this->server = new LocalEppServer($scenario, self::$certificates);

        return new TlsStreamTransport(new TlsOptions(
            host:           '127.0.0.1',
            port:           $this->server->port,
            readTimeout:    $readTimeout,
            peerName:       'localhost',
            caFile:         self::$certificates->caFile,
            localCert:      $localCert,
            maxMessageSize: $maxMessageSize,
        ));
    }

    private function connected(
        string $scenario,
        float $readTimeout = 5.0,
        int $maxMessageSize = 16 * 1024 * 1024,
    ): TlsStreamTransport {
        $transport = $this->transport($scenario, $readTimeout, $maxMessageSize);
        $transport->connect();

        return $transport;
    }

    private function assertNotSent(\Closure $operation): void
    {
        try {
            $operation();
            self::fail('EppConnectionException expected.');
        } catch (EppConnectionException $e) {
            self::assertNotInstanceOf(EppOutcomeUnknownException::class, $e, $e->getMessage());
        }
    }

    private static function command(string $body): string
    {
        return self::message('<command>' . $body . '<clTRID>ABC-12345</clTRID></command>');
    }

    private static function message(string $body): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><epp xmlns="urn:ietf:params:xml:ns:epp-1.0">' . $body . '</epp>';
    }
}
