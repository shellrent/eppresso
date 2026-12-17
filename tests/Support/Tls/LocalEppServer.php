<?php

declare(strict_types=1);

namespace Eppresso\Tests\Support\Tls;

/**
 * Runs epp-tls-server.php in a separate process for one scenario.
 */
final class LocalEppServer
{
    /** @var resource */
    private $process;

    /** @var array<int, resource> */
    private array $pipes;

    public readonly int $port;

    public function __construct(string $scenario, TestCertificates $certificates)
    {
        $process = proc_open(
            [PHP_BINARY, __DIR__ . '/epp-tls-server.php', $scenario, $certificates->serverPem, $certificates->caFile],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        if (!is_resource($process)) {
            throw new \RuntimeException('Cannot start the local EPP server.');
        }
        $this->process = $process;
        $this->pipes   = $pipes;

        stream_set_timeout($pipes[1], 10);
        $port = trim((string) fgets($pipes[1]));
        if (!ctype_digit($port)) {
            $this->stop();
            throw new \RuntimeException('The local EPP server did not start: ' . stream_get_contents($pipes[2]));
        }
        $this->port = (int) $port;
    }

    public function __destruct()
    {
        $this->stop();
    }

    public function stop(): void
    {
        if (!is_resource($this->process)) {
            return;
        }
        proc_terminate($this->process);
        foreach ($this->pipes as $pipe) {
            if (is_resource($pipe)) {
                fclose($pipe);
            }
        }
        proc_close($this->process);
    }
}
