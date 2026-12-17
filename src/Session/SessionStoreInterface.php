<?php

declare(strict_types=1);

namespace Eppresso\Session;

use Eppresso\Exception\EppSessionException;

/**
 * Storage of the session state shared by every process that uses the same endpoint and login.
 *
 * Implementations must make save() atomic (a reader sees the old or the new state, never a
 * partial one) and synchronized() exclusive across processes: the client logs in, records
 * activity and logs out only inside synchronized(), so at most one login happens when a
 * session ends. The client never nests synchronized() calls.
 */
interface SessionStoreInterface
{
    /**
     * Returns the stored state, or a logged-out state when nothing valid is stored.
     *
     * @throws EppSessionException If the storage cannot be read.
     */
    public function load(): SessionState;

    /**
     * Replaces the stored state atomically.
     *
     * @throws EppSessionException If the state cannot be written.
     */
    public function save(SessionState $state): void;

    /**
     * Runs $operation while holding an exclusive lock shared by every process using this store.
     *
     * @template T
     * @param \Closure(): T $operation
     * @param-immediately-invoked-callable $operation
     * @return T
     * @throws EppSessionException If the lock cannot be acquired.
     */
    public function synchronized(\Closure $operation): mixed;
}
