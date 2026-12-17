<?php

declare(strict_types=1);

namespace Eppresso\Exception;

/**
 * Thrown when no concurrency slot becomes free within the wait timeout, or the slots cannot be
 * locked. The request has not been sent.
 */
final class EppConcurrencyException extends EppException
{
    public function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
