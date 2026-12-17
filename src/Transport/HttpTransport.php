<?php

declare(strict_types=1);

namespace Eppresso\Transport;

use Eppresso\Client\HttpOptions;
use Eppresso\Concurrency\ConcurrencyLimiterInterface;
use Eppresso\Exception\EppConcurrencyException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppOutcomeUnknownException;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Cookie\CookieJarInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Client\RequestExceptionInterface;
use Psr\Http\Message\ResponseInterface as HttpResponseInterface;

/**
 * EPP over HTTP(S) POST (Registro.it): one message per request, through any PSR-18 client
 * (Guzzle by default). The EPP session is a cookie: the session strategy hands the transport the
 * cookie jar of the stored session before sending and keeps the cookies it receives.
 *
 * HTTP status codes never throw in the client (`http_errors => false`): a status other than 200
 * becomes an EppConnectionException, or an EppOutcomeUnknownException for 5xx, where the server
 * may have executed the command before failing.
 */
final class HttpTransport implements TransportInterface
{
    private readonly ClientInterface $httpClient;
    private CookieJarInterface $cookies;

    /**
     * @param string                           $url                EPP server URL (e.g. https://epp.nic.it).
     * @param ClientInterface|null             $httpClient         Any PSR-18 client instead of the default Guzzle
     *                                                             client; it must not manage cookies.
     * @param HttpOptions|null                 $httpOptions        Options of the default client.
     * @param ConcurrencyLimiterInterface|null $concurrencyLimiter Limit of the requests in flight across
     *                                                             processes; each request then closes its
     *                                                             connection.
     */
    public function __construct(
        private readonly string $url,
        ?ClientInterface $httpClient = null,
        ?HttpOptions $httpOptions = null,
        private readonly ?ConcurrencyLimiterInterface $concurrencyLimiter = null,
    ) {
        $this->httpClient = $httpClient ?? new Client(($httpOptions ?? new HttpOptions())->toGuzzleOptions());
        $this->cookies    = new CookieJar();
    }

    /**
     * Sends the next messages with the cookies of $cookies, and stores in it those received.
     */
    public function useCookies(CookieJarInterface $cookies): void
    {
        $this->cookies = $cookies;
    }

    public function cookies(): CookieJarInterface
    {
        return $this->cookies;
    }

    /**
     * HTTP has no connection to open and no greeting.
     */
    public function connect(): ?string
    {
        return null;
    }

    public function send(string $xml): TransportReply
    {
        $headers = [
            'Content-Type' => 'text/xml; charset=UTF-8',
            'Accept'       => 'text/xml',
        ];
        if ($this->concurrencyLimiter !== null) {
            // A kept-alive connection would stay open outside the slot and escape the limit.
            $headers['Connection'] = 'close';
        }

        $cookies = $this->cookies;
        $request = $cookies->withCookieHeader(new Request('POST', $this->url, $headers, $xml));

        try {
            $send     = fn (): HttpResponseInterface => $this->httpClient->sendRequest($request);
            $response = $this->concurrencyLimiter !== null ? $this->concurrencyLimiter->run($send) : $send();
        } catch (EppConcurrencyException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $message = 'HTTP request to EPP server failed: ' . $e->getMessage();

            throw self::mayHaveBeenSent($e)
                ? new EppOutcomeUnknownException($message, previous: $e)
                : new EppConnectionException(message: $message, previous: $e);
        }

        $cookies->extractCookies($request, $response);

        $statusCode = $response->getStatusCode();
        $body       = (string) $response->getBody();

        if ($statusCode !== 200) {
            $message = sprintf('EPP server returned HTTP %d.', $statusCode);

            throw $statusCode >= 500
                ? new EppOutcomeUnknownException($message, statusCode: $statusCode, responseBody: $body)
                : new EppConnectionException($message, $statusCode, $body);
        }

        return new TransportReply(
            body:            $body,
            context:         ['httpStatus' => $statusCode],
            requestHeaders:  $request->getHeaders(),
            responseHeaders: $response->getHeaders(),
        );
    }

    /**
     * Forgets the cookies: the next message starts without a session.
     */
    public function close(): void
    {
        $this->cookies = new CookieJar();
    }

    public function isConnected(): bool
    {
        return true;
    }

    /**
     * Whether the request may have reached the server before the failure. Guzzle's cURL handler
     * reports the bytes sent (request_size); without that information only an invalid request
     * (PSR-18 RequestExceptionInterface that is not a network error) is known not to have left.
     */
    private static function mayHaveBeenSent(\Throwable $e): bool
    {
        if ($e instanceof ConnectException || $e instanceof RequestException) {
            $context = $e->getHandlerContext();
            if (isset($context['request_size']) && is_numeric($context['request_size'])) {
                return (int) $context['request_size'] > 0;
            }
        }

        return !($e instanceof RequestExceptionInterface && !$e instanceof NetworkExceptionInterface);
    }
}
