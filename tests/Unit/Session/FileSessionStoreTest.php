<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Session;

use Eppresso\Exception\EppSessionException;
use Eppresso\Session\FileSessionStore;
use Eppresso\Session\SessionState;
use PHPUnit\Framework\TestCase;

final class FileSessionStoreTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/eppresso-store-' . bin2hex(random_bytes(6));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/{,.}*', GLOB_BRACE) ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($this->directory);
    }

    public function testMissingFileIsALoggedOutState(): void
    {
        $state = (new FileSessionStore($this->directory . '/state.json'))->load();

        self::assertFalse($state->loggedIn);
        self::assertSame(0, $state->generation);
    }

    public function testSavedStateIsLoadedBack(): void
    {
        $store = new FileSessionStore($this->directory . '/state.json');
        $state = new SessionState(true, 3, 1_764_000_000, [
            ['Name' => 'JSESSIONID', 'Value' => 'ABC', 'Domain' => 'epp.nic.it'],
        ]);

        $store->save($state);

        self::assertEquals($state, $store->load());
        self::assertSame(0600, fileperms($store->path) & 0777);
        self::assertSame([$store->path], glob($this->directory . '/state.json*'), 'No temporary file is left.');
    }

    public function testCreditIsStoredAndSurvivesNewSessions(): void
    {
        $store = new FileSessionStore($this->directory . '/state.json');
        $store->save((new SessionState(true, 3, 1000))->withCredit('48739.112', 990));

        $loaded = $store->load();
        self::assertSame('48739.112', $loaded->credit);
        self::assertSame(990, $loaded->creditTime);
        self::assertSame('48739.112', $loaded->closed()->credit);
        self::assertSame(990, $loaded->closed()->creditTime);
        self::assertSame($loaded, $loaded->withCredit(null, 2000), 'A login without credit keeps the last one.');
    }

    public function testStateWithoutCreditFromAnOlderVersionIsLoaded(): void
    {
        $state = SessionState::fromArray(['loggedIn' => true, 'generation' => 2, 'lastActivity' => 5, 'cookies' => []]);

        self::assertNotNull($state);
        self::assertNull($state->credit);
        self::assertNull(
            SessionState::fromArray(['loggedIn' => true, 'generation' => 2, 'cookies' => [], 'credit' => 12]),
        );
    }

    public function testFileNameDependsOnEndpointAndLogin(): void
    {
        $it      = FileSessionStore::forEndpoint($this->directory, 'https://epp.nic.it', 'REGISTRAR-REG');
        $deleted = FileSessionStore::forEndpoint($this->directory, 'https://epp-deleted.nic.it', 'REGISTRAR-REG');
        $other   = FileSessionStore::forEndpoint($this->directory, 'https://epp.nic.it', 'OTHER-REG');

        self::assertStringStartsWith($this->directory . '/eppresso-session-', $it->path);
        self::assertCount(3, array_unique([$it->path, $deleted->path, $other->path]));
        self::assertSame(
            $it->path,
            FileSessionStore::forEndpoint($this->directory . '/', 'https://epp.nic.it', 'REGISTRAR-REG')->path,
        );
    }

    public function testSynchronizedReturnsTheResultAndReleasesTheLock(): void
    {
        $store = new FileSessionStore($this->directory . '/state.json');

        self::assertSame(1, $store->synchronized(static fn (): int => 1));
        self::assertSame(2, $store->synchronized(static fn (): int => 2));
    }

    public function testLockIsReleasedWhenTheOperationThrows(): void
    {
        $store = new FileSessionStore($this->directory . '/state.json');

        try {
            $store->synchronized(static fn (): never => throw new \RuntimeException('failed'));
        } catch (\RuntimeException) {
        }

        self::assertTrue($store->synchronized(static fn (): bool => true));
    }

    public function testLockFailureThrowsInsteadOfRunningUnlocked(): void
    {
        $store = new FileSessionStore($this->directory . '/missing/state.json');

        $this->expectException(EppSessionException::class);
        $this->expectExceptionMessage('Unable to open the EPP session lock file');

        $store->synchronized(static fn (): bool => self::fail('The operation must not run without the lock.'));
    }

    public function testWriteFailureThrows(): void
    {
        $this->expectException(EppSessionException::class);

        (new FileSessionStore($this->directory . '/missing/state.json'))->save(new SessionState());
    }
}
