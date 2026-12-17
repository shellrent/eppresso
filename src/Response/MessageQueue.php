<?php

declare(strict_types=1);

namespace Eppresso\Response;

/**
 * The <msgQ> element of a response (RFC 5730 §2.6): the number of queued messages and, in a
 * poll response, the current message.
 */
final readonly class MessageQueue
{
    public function __construct(
        public int $count,
        public ?string $id = null,
        public ?\DateTimeImmutable $qDate = null,
        public ?string $message = null,
    ) {
    }
}
