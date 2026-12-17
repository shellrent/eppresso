<?php

declare(strict_types=1);

namespace Eppresso\Client;

/**
 * Options of the HTTP client that the EPP clients build when none is passed.
 *
 * Cookies are not an option: the EPP client applies the session cookies to every request
 * itself, so they are shared through the session store whatever HTTP client is used.
 */
final readonly class HttpOptions
{
    /**
     * @param float                       $timeout        Total time limit of a request, in seconds.
     * @param float                       $connectTimeout Time limit to connect, in seconds.
     * @param bool|string                 $verify         TLS verification: true, false or a CA bundle path.
     * @param string|null                 $proxy          Proxy URL, e.g. "http://proxy.example:3128".
     * @param string|array{string, string}|null $cert     Client certificate path, or [path, password].
     * @param string|array{string, string}|null $sslKey   Client private key path, or [path, password].
     */
    public function __construct(
        public float $timeout = 30.0,
        public float $connectTimeout = 10.0,
        public bool|string $verify = true,
        public ?string $proxy = null,
        public string|array|null $cert = null,
        public string|array|null $sslKey = null,
    ) {
    }

    /**
     * Guzzle request options. Errors are read from the EPP result codes, so HTTP errors never
     * throw, and EPP requests are never redirected.
     *
     * @return array<string, mixed>
     */
    public function toGuzzleOptions(): array
    {
        return array_filter([
            'http_errors'     => false,
            'allow_redirects' => false,
            'timeout'         => $this->timeout,
            'connect_timeout' => $this->connectTimeout,
            'verify'          => $this->verify,
            'proxy'           => $this->proxy,
            'cert'            => $this->cert,
            'ssl_key'         => $this->sslKey,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
