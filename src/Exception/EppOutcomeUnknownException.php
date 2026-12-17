<?php

declare(strict_types=1);

namespace Eppresso\Exception;

/**
 * The connection failed after the message may have reached the server: the command may or may
 * not have been executed. It is never sent again automatically unless it is retry-safe; check
 * its effect (e.g. with an info command or the poll queue) before repeating it.
 */
final class EppOutcomeUnknownException extends EppConnectionException
{
    /**
     * @param string|null $command The command (e.g. "domain:create"), when known.
     * @param string|null $clTRID  The clTRID of the command, to reconcile with the registry.
     */
    public function __construct(
        string $message,
        public readonly ?string $command = null,
        public readonly ?string $clTRID = null,
        int $statusCode = 0,
        string $responseBody = '',
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $responseBody, $previous);
    }

    /**
     * The same failure, with the command and the clTRID it concerns.
     */
    public function forCommand(?string $command, ?string $clTRID): self
    {
        return new self(
            $this->getMessage(),
            $command,
            $clTRID,
            $this->statusCode,
            $this->responseBody,
            $this->getPrevious() ?? $this,
        );
    }
}
