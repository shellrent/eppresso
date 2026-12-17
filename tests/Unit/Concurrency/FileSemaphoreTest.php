<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Concurrency;

use Eppresso\Concurrency\FileSemaphore;
use Eppresso\Exception\EppConcurrencyException;
use PHPUnit\Framework\TestCase;

final class FileSemaphoreTest extends TestCase
{
    private string $directory;

    /** @var list<resource> */
    private array $heldSlots = [];

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/eppresso-slots-' . bin2hex(random_bytes(6));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach ($this->heldSlots as $handle) {
            fclose($handle);
        }

        foreach (glob($this->directory . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->directory);
    }

    public function testRunReturnsTheResultAndReleasesTheSlot(): void
    {
        $semaphore = new FileSemaphore($this->directory . '/epp', 1, waitTimeout: 0.2);

        self::assertSame(1, $semaphore->run(static fn (): int => 1));
        self::assertSame(2, $semaphore->run(static fn (): int => 2));
    }

    public function testSlotIsReleasedWhenTheOperationThrows(): void
    {
        $semaphore = new FileSemaphore($this->directory . '/epp', 1, waitTimeout: 0.2);

        try {
            $semaphore->run(static fn (): never => throw new \RuntimeException('failed'));
        } catch (\RuntimeException) {
        }

        self::assertTrue($semaphore->run(static fn (): bool => true));
    }

    public function testFreeSlotIsUsedWhenOthersAreTaken(): void
    {
        $semaphore = new FileSemaphore($this->directory . '/epp', 3, waitTimeout: 0.2);
        $this->holdSlot($this->directory . '/epp.0.lock');
        $this->holdSlot($this->directory . '/epp.2.lock');

        self::assertTrue($semaphore->run(static fn (): bool => true));
    }

    public function testTimeoutWhenEverySlotIsTaken(): void
    {
        $semaphore = new FileSemaphore($this->directory . '/epp', 2, waitTimeout: 0.1);
        $this->holdSlot($this->directory . '/epp.0.lock');
        $this->holdSlot($this->directory . '/epp.1.lock');

        $this->expectException(EppConcurrencyException::class);
        $this->expectExceptionMessage('No EPP connection slot free after 0.1 s (2 slots).');

        $semaphore->run(static fn (): bool => self::fail('The operation must not run without a slot.'));
    }

    public function testSlotFileErrorThrows(): void
    {
        $this->expectException(EppConcurrencyException::class);
        $this->expectExceptionMessage('Unable to open the EPP slot file');

        (new FileSemaphore($this->directory . '/missing/epp', 1))->run(static fn (): bool => true);
    }

    public function testAtLeastOneSlotIsRequired(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new FileSemaphore($this->directory . '/epp', 0);
    }

    /**
     * The registry limits connections per client IP: one semaphore per host, whatever the path.
     */
    public function testSemaphoreIsSharedByHost(): void
    {
        $it       = FileSemaphore::forEndpoint($this->directory, 'https://epp.nic.it', 3);
        $samehost = FileSemaphore::forEndpoint($this->directory . '/', 'https://EPP.nic.it/path', 3);
        $deleted  = FileSemaphore::forEndpoint($this->directory, 'https://epp-deleted.nic.it', 3);

        self::assertSame($it->pathPrefix, $samehost->pathPrefix);
        self::assertNotSame($it->pathPrefix, $deleted->pathPrefix);
        self::assertStringStartsWith($this->directory . '/eppresso-slots-', $it->pathPrefix);
    }

    private function holdSlot(string $path): void
    {
        $handle = fopen($path, 'c');
        self::assertIsResource($handle);
        self::assertTrue(flock($handle, LOCK_EX | LOCK_NB));
        $this->heldSlots[] = $handle;
    }
}
