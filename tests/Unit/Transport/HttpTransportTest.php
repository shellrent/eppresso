<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Transport;

use Eppresso\Client\HttpOptions;
use Eppresso\Concurrency\ConcurrencyLease;
use Eppresso\Concurrency\ConcurrencyLimiterInterface;
use Eppresso\Exception\EppConcurrencyException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppOutcomeUnknownException;
use Eppresso\Transport\HttpTransport;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

final class HttpTransportTest extends TestCase
{
    private const string URL = 'https://epp.test.example/';
    private const string XML = '<epp xmlns="urn:ietf:params:xml:ns:epp-1.0"><hello/></epp>';

    /** @var array<int, array{request: RequestInterface, response: mixed}> */
    private array $history = [];

    public function testSendsAPostAndReturnsTheReply(): void
    {
        $transport = $this->transport([new Response(200, ['X-Server' => 'epp'], '<epp/>')]);

        $reply = $transport->send(self::XML);

        self::assertNull($transport->connect());
        self::assertTrue($transport->isConnected());
        self::assertSame('<epp/>', $reply->body);
        self::assertSame(['httpStatus' => 200], $reply->context);
        self::assertSame(['epp'], $reply->responseHeaders['X-Server']);
        $request = $this->history[0]['request'];
        self::assertSame('POST', $request->getMethod());
        self::assertSame(self::URL, (string) $request->getUri());
        self::assertSame('text/xml; charset=UTF-8', $request->getHeaderLine('Content-Type'));
        self::assertSame(self::XML, (string) $request->getBody());
        self::assertFalse($request->hasHeader('Connection'));
    }

    public function testSendsAndKeepsTheCookiesOfTheSession(): void
    {
        $transport = $this->transport([
            new Response(200, ['Set-Cookie' => 'JSESSIONID=NEW; Path=/'], '<epp/>'),
            new Response(200, [], '<epp/>'),
        ]);
        // As in a stored session: a host-only cookie received from the server.
        $cookies = new CookieJar();
        $cookies->extractCookies(
            new Request('POST', self::URL),
            new Response(200, ['Set-Cookie' => 'JSESSIONID=OLD; Path=/']),
        );

        $transport->useCookies($cookies);
        $transport->send(self::XML);
        $transport->close();
        $transport->send(self::XML);

        self::assertSame('JSESSIONID=OLD', $this->history[0]['request']->getHeaderLine('Cookie'));
        self::assertSame('NEW', $cookies->getCookieByName('JSESSIONID')?->getValue());
        self::assertFalse($this->history[1]['request']->hasHeader('Cookie'), 'close() forgets the cookies.');
    }

    public function testTheConcurrencyLimiterWrapsTheRequestAndClosesTheConnection(): void
    {
        $limiter = new class implements ConcurrencyLimiterInterface {
            public int $runs = 0;

            public function run(\Closure $operation): mixed
            {
                $this->runs++;

                return $operation();
            }

            public function acquire(): ConcurrencyLease
            {
                return new ConcurrencyLease(static function (): void {
                });
            }
        };
        $transport = $this->transport([new Response(200, [], '<epp/>')], $limiter);

        $transport->send(self::XML);

        self::assertSame(1, $limiter->runs);
        self::assertSame('close', $this->history[0]['request']->getHeaderLine('Connection'));
    }

    public function testNoFreeSlotMeansNothingWasSent(): void
    {
        $limiter = new class implements ConcurrencyLimiterInterface {
            public function run(\Closure $operation): mixed
            {
                throw new EppConcurrencyException('No free slot.');
            }

            public function acquire(): ConcurrencyLease
            {
                throw new EppConcurrencyException('No free slot.');
            }
        };
        $transport = $this->transport([], $limiter);

        $this->expectException(EppConcurrencyException::class);

        $transport->send(self::XML);
    }

    /**
     * @return iterable<string, array{int, class-string<EppConnectionException>}>
     */
    public static function httpErrors(): iterable
    {
        yield '404: the EPP server never saw the command' => [404, EppConnectionException::class];
        yield '500: the server may have executed it' => [500, EppOutcomeUnknownException::class];
        yield '504: a proxy gave up waiting' => [504, EppOutcomeUnknownException::class];
    }

    /**
     * @param class-string<EppConnectionException> $expected
     */
    #[DataProvider('httpErrors')]
    public function testHttpErrorStatuses(int $status, string $expected): void
    {
        $transport = $this->transport([new Response($status, [], 'error page')]);

        try {
            $transport->send(self::XML);
            self::fail('EppConnectionException expected.');
        } catch (EppConnectionException $e) {
            self::assertSame($expected, $e::class);
            self::assertSame($status, $e->statusCode);
            self::assertSame('error page', $e->responseBody);
        }
    }

    /**
     * @return iterable<string, array{\Throwable, bool}>
     */
    public static function networkErrors(): iterable
    {
        $request = new Request('POST', self::URL);

        yield 'connect failure, nothing sent' => [
            new ConnectException('Connection refused', $request, null, ['errno' => 7, 'request_size' => 0]),
            false,
        ];
        yield 'timeout after sending' => [
            new ConnectException('Operation timed out', $request, null, ['errno' => 28, 'request_size' => 312]),
            true,
        ];
        yield 'receive failure after sending' => [
            new RequestException('Recv failure', $request, null, null, ['errno' => 56, 'request_size' => 312]),
            true,
        ];
        yield 'invalid request, never sent' => [new RequestException('Invalid header', $request), false];
        yield 'network error of another client, unknown' => [new ConnectException('Network down', $request), true];
    }

    #[DataProvider('networkErrors')]
    public function testNetworkErrorsSayWhetherTheRequestMayHaveBeenSent(\Throwable $error, bool $mayHaveBeenSent): void
    {
        $transport = $this->transport([$error]);

        try {
            $transport->send(self::XML);
            self::fail('EppConnectionException expected.');
        } catch (EppConnectionException $e) {
            self::assertSame($mayHaveBeenSent, $e instanceof EppOutcomeUnknownException);
            self::assertSame($error, $e->getPrevious());
        }
    }

    public function testRealConnectionRefusedIsNotSent(): void
    {
        $options   = new HttpOptions(timeout: 2, connectTimeout: 2);
        $transport = new HttpTransport('http://127.0.0.1:1/', httpOptions: $options);

        try {
            $transport->send(self::XML);
            self::fail('EppConnectionException expected.');
        } catch (EppConnectionException $e) {
            self::assertNotInstanceOf(EppOutcomeUnknownException::class, $e);
        }
    }

    public function testRealTimeoutAfterSendingHasAnUnknownOutcome(): void
    {
        // The kernel accepts the connection and buffers the request; nobody ever answers.
        $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        self::assertNotFalse($server, (string) $errstr);
        $address   = stream_socket_get_name($server, false);
        $options   = new HttpOptions(timeout: 1, connectTimeout: 1);
        $transport = new HttpTransport("http://{$address}/", httpOptions: $options);

        try {
            $transport->send(self::XML);
            self::fail('EppOutcomeUnknownException expected.');
        } catch (EppOutcomeUnknownException $e) {
            self::assertStringContainsString('timed out', $e->getMessage());
        } finally {
            fclose($server);
        }
    }

    /**
     * @param list<Response|\Throwable> $responses
     */
    private function transport(array $responses, ?ConcurrencyLimiterInterface $limiter = null): HttpTransport
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));

        return new HttpTransport(
            self::URL,
            new Client(['handler' => $stack, 'http_errors' => false]),
            concurrencyLimiter: $limiter,
        );
    }
}
