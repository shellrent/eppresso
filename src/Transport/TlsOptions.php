<?php

declare(strict_types=1);

namespace Eppresso\Transport;

/**
 * Connection settings of TlsStreamTransport (RFC 5734).
 *
 * - EURid: host from the registrar extranet (e.g. epp.registry.eu, OT&E epp.tryout.registry.eu),
 *   port 700, TLS 1.2 with ECDHE-GCM suites (Registration Guidelines Part 2 §2.4); registered IP
 *   addresses; no client certificate.
 * - .it.com: epp.it.com (OT&E ote-epp.it.com) with the client certificate and key created with the
 *   API key, whose CN is the login; IP addresses whitelisted for the key.
 */
final readonly class TlsOptions
{
    /**
     * @param string      $host           Server host name.
     * @param int         $port           Server port (700 is the EPP port of RFC 5734).
     * @param float       $connectTimeout Seconds to open the TCP connection and complete the TLS handshake.
     * @param float       $readTimeout    Seconds to receive a whole message (the greeting, or the answer to a
     *                                    command).
     * @param float       $writeTimeout   Seconds to send a whole message.
     * @param bool        $verifyPeer     Verify the server certificate and host name; never disable it in
     *                                    production.
     * @param string|null $peerName       Name expected in the server certificate (and sent as SNI); defaults to
     *                                    the host.
     * @param string|null $caFile         CA bundle that signs the server certificate; system CAs by default.
     * @param string|null $caPath         Directory of CA certificates; system CAs by default.
     * @param string|null $localCert      Client certificate (PEM), optionally followed by its key.
     * @param string|null $localKey       Client private key (PEM), when not in $localCert.
     * @param string|null $passphrase     Passphrase of the client private key.
     * @param string|null $ciphers        OpenSSL cipher list, when the registry requires specific suites.
     * @param int         $maxMessageSize Largest message accepted, in bytes, header included.
     * @throws \InvalidArgumentException On an invalid setting.
     */
    public function __construct(
        public string $host,
        public int $port = 700,
        public float $connectTimeout = 10.0,
        public float $readTimeout = 60.0,
        public float $writeTimeout = 10.0,
        public bool $verifyPeer = true,
        public ?string $peerName = null,
        public ?string $caFile = null,
        public ?string $caPath = null,
        public ?string $localCert = null,
        public ?string $localKey = null,
        #[\SensitiveParameter]
        public ?string $passphrase = null,
        public ?string $ciphers = null,
        public int $maxMessageSize = 16 * 1024 * 1024,
    ) {
        if ($host === '' || preg_match('/[\s\/]/', $host) === 1) {
            throw new \InvalidArgumentException(sprintf('Invalid EPP host "%s".', $host));
        }
        if ($port < 1 || $port > 65535) {
            throw new \InvalidArgumentException(sprintf('Invalid EPP port %d.', $port));
        }
        if ($connectTimeout <= 0 || $readTimeout <= 0 || $writeTimeout <= 0) {
            throw new \InvalidArgumentException('The timeouts must be greater than zero.');
        }
        if ($localKey !== null && $localCert === null) {
            throw new \InvalidArgumentException('A client key needs a client certificate.');
        }
        if ($maxMessageSize < 1024) {
            throw new \InvalidArgumentException('The maximum message size must be at least 1024 bytes.');
        }
    }

    /**
     * The TLS versions offered: 1.2 and, when OpenSSL supports it, 1.3.
     */
    public static function cryptoMethod(): int
    {
        return STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT
            | (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT : 0);
    }

    /**
     * Options of the "ssl" stream context.
     *
     * @return array<string, bool|int|string>
     */
    public function sslContext(): array
    {
        return array_filter([
            'verify_peer'       => $this->verifyPeer,
            'verify_peer_name'  => $this->verifyPeer,
            'allow_self_signed' => false,
            'peer_name'         => $this->peerName ?? $this->host,
            'SNI_enabled'       => true,
            'crypto_method'     => self::cryptoMethod(),
            'cafile'            => $this->caFile,
            'capath'            => $this->caPath,
            'local_cert'        => $this->localCert,
            'local_pk'          => $this->localKey,
            'passphrase'        => $this->passphrase,
            'ciphers'           => $this->ciphers,
            'disable_compression' => true,
        ], static fn (bool|int|string|null $value): bool => $value !== null);
    }
}
