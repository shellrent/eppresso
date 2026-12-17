<?php

declare(strict_types=1);

namespace Eppresso\Concurrency;

use Eppresso\Exception\EppConcurrencyException;

/**
 * Counting semaphore shared by the processes of one host: N slot files locked with flock().
 *
 * A process takes the first slot it can lock without blocking; when all are taken it retries
 * every few milliseconds until the wait timeout, then throws EppConcurrencyException. The
 * operating system releases a slot when its process ends, so a crashed worker never keeps
 * one.
 */
final class FileSemaphore implements ConcurrencyLimiterInterface
{
    /**
     * @param string $pathPrefix  Slot files are "<pathPrefix>.<n>.lock".
     * @param int    $slots       Maximum number of operations at the same time.
     * @param float  $waitTimeout Seconds to wait for a free slot.
     */
    public function __construct(
        public readonly string $pathPrefix,
        public readonly int $slots,
        public readonly float $waitTimeout = 30.0,
    ) {
        if ($slots < 1) {
            throw new \InvalidArgumentException('A semaphore needs at least one slot.');
        }
    }

    /**
     * A semaphore in $directory for the host of $baseUrl: the registry limits connections per
     * client IP address, whatever login or path is used.
     */
    public static function forEndpoint(
        string $directory,
        string $baseUrl,
        int $slots,
        float $waitTimeout = 30.0,
    ): self {
        $host = parse_url($baseUrl, PHP_URL_HOST);
        $key  = substr(hash('sha256', is_string($host) ? strtolower($host) : $baseUrl), 0, 32);

        return new self(rtrim($directory, '/') . '/eppresso-slots-' . $key, $slots, $waitTimeout);
    }

    /**
     * A semaphore in $directory for one account on one host: for registries that limit the
     * connections per registrar account (EURid: 6, .it.com: 30 sessions).
     */
    public static function forAccount(
        string $directory,
        string $host,
        string $login,
        int $slots,
        float $waitTimeout = 30.0,
    ): self {
        $key = substr(hash('sha256', strtolower($host) . "\0" . $login), 0, 32);

        return new self(rtrim($directory, '/') . '/eppresso-slots-' . $key, $slots, $waitTimeout);
    }

    public function run(\Closure $operation): mixed
    {
        $lease = $this->acquire();

        try {
            return $operation();
        } finally {
            $lease->release();
        }
    }

    public function acquire(): ConcurrencyLease
    {
        $handle = $this->lockSlot();

        return new ConcurrencyLease(static function () use ($handle): void {
            flock($handle, LOCK_UN);
            fclose($handle);
        });
    }

    /**
     * @return resource
     * @throws EppConcurrencyException
     */
    private function lockSlot()
    {
        $deadline = microtime(true) + $this->waitTimeout;
        $first    = random_int(0, $this->slots - 1);

        while (true) {
            // Start from a random slot so that waiting processes spread over the slot files.
            for ($i = 0; $i < $this->slots; $i++) {
                $path   = $this->pathPrefix . '.' . (($first + $i) % $this->slots) . '.lock';
                $handle = @fopen($path, 'c');
                if ($handle === false) {
                    throw new EppConcurrencyException(sprintf('Unable to open the EPP slot file %s.', $path));
                }

                if (flock($handle, LOCK_EX | LOCK_NB)) {
                    return $handle;
                }

                fclose($handle);
            }

            if (microtime(true) >= $deadline) {
                throw new EppConcurrencyException(sprintf(
                    'No EPP connection slot free after %.1f s (%d slots).',
                    $this->waitTimeout,
                    $this->slots,
                ));
            }

            usleep(random_int(5_000, 20_000));
        }
    }
}
