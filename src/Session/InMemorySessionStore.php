<?php

declare(strict_types=1);

namespace Eppresso\Session;

/**
 * Session state kept in memory: the session lives as long as the client object and is not
 * shared with other processes. Default store of the clients.
 */
final class InMemorySessionStore implements SessionStoreInterface
{
    private SessionState $state;

    public function __construct()
    {
        $this->state = new SessionState();
    }

    public function load(): SessionState
    {
        return $this->state;
    }

    public function save(SessionState $state): void
    {
        $this->state = $state;
    }

    public function synchronized(\Closure $operation): mixed
    {
        return $operation();
    }
}
