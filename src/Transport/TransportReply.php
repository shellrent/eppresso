<?php

declare(strict_types=1);

namespace Eppresso\Transport;

/**
 * The reply to one message, with what the transport knows about the exchange for the log.
 */
final readonly class TransportReply
{
    /**
     * @param string                                $body            The EPP XML of the reply.
     * @param array<string, int|string>             $context         Transport details for the log (e.g. httpStatus).
     * @param array<array-key, string|array<string>> $requestHeaders  HTTP headers sent, unredacted.
     * @param array<array-key, string|array<string>> $responseHeaders HTTP headers received, unredacted.
     */
    public function __construct(
        public string $body,
        public array $context = [],
        public array $requestHeaders = [],
        public array $responseHeaders = [],
    ) {
    }
}
