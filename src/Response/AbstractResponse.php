<?php

declare(strict_types=1);

namespace Eppresso\Response;

/**
 * Base of every typed EPP response: exposes the result code and message, the transaction IDs
 * and the message queue as public properties and through ResponseInterface.
 */
abstract readonly class AbstractResponse implements ResponseInterface
{
    public int $resultCode;
    public string $resultMsg;
    public ?string $clTRID;
    public ?string $svTRID;
    public ?MessageQueue $messageQueue;

    /**
     * Data in namespaces not declared at login, moved by the server into <extValue> (RFC 9038).
     *
     * @var list<UnhandledNamespace>
     */
    public array $unhandledNamespaces;

    public function __construct(ResponseMeta $meta)
    {
        $this->resultCode   = $meta->resultCode;
        $this->resultMsg    = $meta->resultMsg;
        $this->clTRID       = $meta->clTRID;
        $this->svTRID       = $meta->svTRID;
        $this->messageQueue = $meta->messageQueue;
        $this->unhandledNamespaces = $meta->unhandledNamespaces;
    }

    /**
     * The first element moved into <extValue> in $namespace (RFC 9038), or null.
     */
    public function unhandledNamespace(string $namespace): ?UnhandledNamespace
    {
        foreach ($this->unhandledNamespaces as $unhandled) {
            if ($unhandled->namespace === $namespace) {
                return $unhandled;
            }
        }

        return null;
    }

    public function getResultCode(): int
    {
        return $this->resultCode;
    }

    public function getResultMsg(): string
    {
        return $this->resultMsg;
    }

    public function isPending(): bool
    {
        return $this->resultCode === 1001;
    }

    public function getClTRID(): ?string
    {
        return $this->clTRID;
    }

    public function getSvTRID(): ?string
    {
        return $this->svTRID;
    }

    public function getMessageQueue(): ?MessageQueue
    {
        return $this->messageQueue;
    }
}
