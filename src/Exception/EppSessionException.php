<?php

declare(strict_types=1);

namespace Eppresso\Exception;

/**
 * Thrown when the shared session state cannot be locked, read or written.
 */
final class EppSessionException extends EppException
{
    public function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
