<?php

declare(strict_types=1);

namespace Eppresso\Tests\Integration\Process;

use Eppresso\Session\FileSessionStore;
use PHPUnit\Framework\TestCase;

/**
 * Real processes sharing one session through a FileSessionStore, against a mock Registro.it
 * endpoint served by "php -S" with concurrent workers.
 */
final class SharedSessionProcessTest extends TestCase
{
    private const int WORKERS  = 6;
    private const int COMMANDS = 10;

    private string $directory;
    private string $baseUrl;

    /** @var resource|null */
    private $server = null;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/eppresso-process-' . bin2hex(random_bytes(6));
        mkdir($this->directory);

        $port          = self::freePort();
        $this->baseUrl = 'http://127.0.0.1:' . $port;

        $server = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . $port, dirname(__DIR__, 2) . '/Support/MockEppServer/router.php'],
            [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
            null,
            array_merge(getenv(), [
                'EPPRESSO_MOCK_STATE'    => $this->directory . '/server.json',
                'PHP_CLI_SERVER_WORKERS' => '4',
            ]),
        );
        self::assertIsResource($server);
        $this->server = $server;

        $deadline = microtime(true) + 5;
        while (@fsockopen('127.0.0.1', $port) === false) {
            self::assertLessThan($deadline, microtime(true), 'The mock EPP server did not start.');
            usleep(20000);
        }
    }

    protected function tearDown(): void
    {
        if ($this->server !== null) {
            proc_terminate($this->server);
            proc_close($this->server);
        }

        foreach (glob($this->directory . '/{,.}*', GLOB_BRACE) ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($this->directory);
    }

    public function testConcurrentProcessesLogInOncePerSession(): void
    {
        $statePath = $this->directory . '/session.json';

        $this->runWorkers($statePath);
        $stats = $this->stats();

        self::assertSame(1, $stats['logins'], 'One login for the first session.');
        self::assertSame(self::WORKERS * self::COMMANDS, $stats['commands']);

        // The server ends the session: every worker gets 4015 at its next command.
        $this->get('/expire');
        $this->runWorkers($statePath);
        $stats = $this->stats();

        self::assertSame(2, $stats['logins'], 'One more login after the server closed the session.');
        self::assertSame(2 * self::WORKERS * self::COMMANDS, $stats['commands'], 'Every command succeeded.');
        self::assertSame(0, $stats['loginsWithOpenSession'], 'No login was sent with the cookie of an open session.');

        $state = (new FileSessionStore($statePath))->load();
        self::assertSame(2, $state->generation);
        self::assertSame('S2', $state->cookies[0]['Value'] ?? null, 'The stored cookie is the one of the last login.');
    }

    public function testSemaphoreLimitsTheRequestsInFlight(): void
    {
        $statePath = $this->directory . '/session.json';

        // Without a limit the server (4 workers) handles more than 2 requests at a time.
        $this->runWorkers($statePath);
        self::assertGreaterThan(2, $this->stats()['maxInFlight'], 'The test needs overlapping requests.');

        $this->get('/reset-peak');
        $this->runWorkers($statePath, slots: 2);
        $stats = $this->stats();

        self::assertSame(2, $stats['maxInFlight'], 'At most 2 requests in flight with 2 slots.');
        self::assertSame(2 * self::WORKERS * self::COMMANDS, $stats['commands'], 'Every command succeeded.');
        self::assertSame(1, $stats['logins']);
    }

    private function runWorkers(string $statePath, ?int $slots = null): void
    {
        $processes = [];
        for ($i = 0; $i < self::WORKERS; $i++) {
            $process = proc_open(
                [
                    PHP_BINARY,
                    dirname(__DIR__, 2) . '/Support/MockEppServer/worker.php',
                    $this->baseUrl,
                    $statePath,
                    (string) self::COMMANDS,
                    ...($slots !== null ? [(string) $slots] : []),
                ],
                [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
            );
            self::assertIsResource($process);
            $processes[] = [$process, $pipes];
        }

        foreach ($processes as [$process, $pipes]) {
            $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);

            self::assertSame(0, proc_close($process), 'Worker failed: ' . $output);
        }
    }

    /**
     * @return array{logins: int, loginsWithOpenSession: int, commands: int, notOpen: int, maxInFlight: int}
     */
    private function stats(): array
    {
        $stats = json_decode($this->get('/stats'), true);
        self::assertIsArray($stats);

        $counters = [];
        foreach (['logins', 'loginsWithOpenSession', 'commands', 'notOpen', 'maxInFlight'] as $name) {
            self::assertIsInt($stats[$name] ?? null);
            $counters[$name] = $stats[$name];
        }

        return $counters;
    }

    private function get(string $path): string
    {
        $content = file_get_contents($this->baseUrl . $path);
        self::assertIsString($content);

        return $content;
    }

    private static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($socket);
        $name = stream_socket_get_name($socket, false);
        fclose($socket);
        self::assertIsString($name);

        return (int) substr($name, strrpos($name, ':') + 1);
    }
}
