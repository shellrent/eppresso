<?php

declare(strict_types=1);

namespace Eppresso\Exception;

/**
 * Thrown when an EPP XML response cannot be parsed.
 *
 * When the response itself was readable but a field is missing or has an unexpected value,
 * the exception carries the field, the value and the result code and transaction IDs of the
 * response. A result code below 2000 means that the server executed the command: only the
 * typed response could not be built (see commandSucceeded()).
 */
final class EppParseException extends EppException
{
    /**
     * @param string|null $field      Element or attribute that could not be parsed (e.g. "domain:exDate").
     * @param string|null $value      The unexpected value; null when the field is missing.
     * @param int|null    $resultCode Result code of the response, when it could be read.
     */
    public function __construct(
        string $message,
        ?\Throwable $previous = null,
        public readonly ?string $field = null,
        public readonly ?string $value = null,
        public readonly ?int $resultCode = null,
        public readonly ?string $clTRID = null,
        public readonly ?string $svTRID = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /**
     * True when the response reports success (result code < 2000): the server executed the
     * command even though the response could not be parsed.
     */
    public function commandSucceeded(): bool
    {
        return $this->resultCode !== null && $this->resultCode < 2000;
    }
}
