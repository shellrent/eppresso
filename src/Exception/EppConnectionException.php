<?php

declare(strict_types=1);

namespace Eppresso\Exception;

/**
 * Thrown when an HTTP/transport-level error occurs communicating with the EPP server. A plain
 * EppConnectionException means that the message did not reach the server and can be sent again;
 * EppOutcomeUnknownException means that it may have.
 */
class EppConnectionException extends EppException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly string $responseBody = '',
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
