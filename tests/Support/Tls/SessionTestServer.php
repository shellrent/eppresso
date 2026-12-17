<?php

declare(strict_types=1);

namespace Eppresso\Tests\Support\Tls;

/**
 * Runs epp-session-server.php in a separate process and reads what it saw.
 */
final class SessionTestServer
{
    /** @var resource */
    private $process;

    /** @var array<int, resource> */
    private array $pipes;

    private readonly string $statsFile;

    public readonly int $port;

    public function __construct(string $scenario, TestCertificates $certificates)
    {
        $this->statsFile = $certificates->directory . '/stats-' . bin2hex(random_bytes(4)) . '.json';
        $process         = proc_open(
            [PHP_BINARY, __DIR__ . '/epp-session-server.php', $scenario, $certificates->serverPem, $this->statsFile],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        if (!is_resource($process)) {
            throw new \RuntimeException('Cannot start the session test server.');
        }
        $this->process = $process;
        $this->pipes   = $pipes;

        stream_set_timeout($pipes[1], 10);
        $port = trim((string) fgets($pipes[1]));
        if (!ctype_digit($port)) {
            $this->stop();
            throw new \RuntimeException('The session test server did not start: ' . stream_get_contents($pipes[2]));
        }
        $this->port = (int) $port;
    }

    public function __destruct()
    {
        $this->stop();
    }

    /**
     * What the server saw so far, after $waitMs milliseconds for in-flight events.
     *
     * @return array{
     *     connections: int,
     *     maxConcurrent: int,
     *     logins: list<array{
     *         connection: int,
     *         pw: string,
     *         newPW: string|null,
     *         loginSecPw: string|null,
     *         objURIs: list<string>,
     *         extURIs: list<string>
     *     }>,
     *     commands: list<string>,
     *     logouts: int
     * }
     */
    public function stats(int $waitMs = 150): array
    {
        usleep($waitMs * 1000);
        /** @var array{connections: int, maxConcurrent: int, logins: list<array{connection: int, pw: string, newPW: string|null, loginSecPw: string|null, objURIs: list<string>, extURIs: list<string>}>, commands: list<string>, logouts: int} $stats */
        $stats = json_decode((string) file_get_contents($this->statsFile), true, flags: JSON_THROW_ON_ERROR);

        return $stats;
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
        @unlink($this->statsFile);
    }
}
