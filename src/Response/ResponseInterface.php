<?php

declare(strict_types=1);

namespace Eppresso\Response;

/**
 * Common view of every EPP <response>: result, transaction IDs and message queue.
 */
interface ResponseInterface
{
    /** EPP result code: 1000 completed, 1001 pending, 1300/1301 poll, 1500 ending session. */
    public function getResultCode(): int;

    public function getResultMsg(): string;

    /** True for 1001: the server accepted the command and will complete it later. */
    public function isPending(): bool;

    public function getClTRID(): ?string;

    public function getSvTRID(): ?string;

    /** The <msgQ> of the response, when the server reports queued messages. */
    public function getMessageQueue(): ?MessageQueue;
}
