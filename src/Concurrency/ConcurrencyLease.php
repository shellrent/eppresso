<?php

declare(strict_types=1);

namespace Eppresso\Concurrency;

/**
 * A slot taken from a ConcurrencyLimiterInterface and held until release(), destruction or the
 * end of the process: e.g. for the whole life of a TCP connection.
 */
final class ConcurrencyLease
{
    private ?\Closure $release;

    /**
     * @param \Closure(): void $release Frees the slot; called once.
     */
    public function __construct(\Closure $release)
    {
        $this->release = $release;
    }

    public function __destruct()
    {
        $this->release();
    }

    public function release(): void
    {
        $release       = $this->release;
        $this->release = null;

        if ($release !== null) {
            $release();
        }
    }

    public function isHeld(): bool
    {
        return $this->release !== null;
    }
}
