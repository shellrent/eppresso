<?php

declare(strict_types=1);

namespace Eppresso\Concurrency;

use Eppresso\Exception\EppConcurrencyException;

/**
 * Limits how many operations run at the same time across the processes of a host, e.g. the
 * requests to a registry that accepts a limited number of connections per IP address.
 */
interface ConcurrencyLimiterInterface
{
    /**
     * Runs $operation in a free slot, waiting for one if all are taken.
     *
     * @template T
     * @param \Closure(): T $operation
     * @param-immediately-invoked-callable $operation
     * @return T
     * @throws EppConcurrencyException If no slot becomes free in time.
     */
    public function run(\Closure $operation): mixed;

    /**
     * Takes a free slot, waiting for one if all are taken, and keeps it until the lease is
     * released: e.g. for the whole life of a TCP connection (ADR 0001).
     *
     * @throws EppConcurrencyException If no slot becomes free in time.
     */
    public function acquire(): ConcurrencyLease;
}
