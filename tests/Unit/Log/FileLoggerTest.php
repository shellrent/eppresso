<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Log;

use Eppresso\Log\FileLogger;
use Eppresso\Log\LogWriteException;
use PHPUnit\Framework\TestCase;
use Psr\Log\InvalidArgumentException;
use Psr\Log\LogLevel;

final class FileLoggerTest extends TestCase
{
    private string $path = '';

    protected function setUp(): void
    {
        $this->path = (string) tempnam(sys_get_temp_dir(), 'eppresso-log-');
    }

    protected function tearDown(): void
    {
        @chmod($this->path, 0600);
        @unlink($this->path);
    }

    public function testRecordFormat(): void
    {
        $logger = new FileLogger($this->path);

        $logger->info('EPP login on {registry}', [
            'registry'  => 'registro.it',
            'durationMs' => 12,
            'reasons'   => ['first', 'second'],
            'when'      => new \DateTimeImmutable('2026-12-15T10:00:00+01:00'),
            'exception' => new \RuntimeException('boom'),
            'request'   => '<epp><hello/></epp>',
            'response'  => "line 1\nline 2",
        ]);

        $log = (string) file_get_contents($this->path);
        self::assertMatchesRegularExpression(
            '~^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d\.\d{3}Z INFO EPP login on registro\.it \{"registry":"registro\.it",'
            . '"durationMs":12,"reasons":\["first","second"\],"when":"2026-12-15T10:00:00\+01:00",'
            . '"exception":"RuntimeException: boom"\}\n--- request ---\n<epp><hello/></epp>\n--- response ---\n'
            . 'line 1\nline 2\n$~',
            $log,
        );
    }

    public function testTimestampIsUtcWhateverTheDefaultTimezone(): void
    {
        $timezone = date_default_timezone_get();
        date_default_timezone_set('Europe/Rome');

        try {
            (new FileLogger($this->path))->error('x');
        } finally {
            date_default_timezone_set($timezone);
        }

        $timestamp = substr((string) file_get_contents($this->path), 0, 24);
        $parsed    = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s.v\Z', $timestamp, new \DateTimeZone('UTC'));
        self::assertNotFalse($parsed);
        self::assertLessThan(5, abs($parsed->getTimestamp() - time()));
    }

    public function testRecordsBelowTheMinimumLevelAreSkipped(): void
    {
        $logger = new FileLogger($this->path, LogLevel::WARNING);

        $logger->debug('debug');
        $logger->info('info');
        $logger->warning('warning');
        $logger->critical('critical');

        $log = (string) file_get_contents($this->path);
        self::assertStringNotContainsString('debug', $log);
        self::assertStringNotContainsString('INFO', $log);
        self::assertStringContainsString('WARNING warning', $log);
        self::assertStringContainsString('CRITICAL critical', $log);
    }

    public function testUnknownLevelIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new FileLogger($this->path))->log('verbose', 'x');
    }

    public function testUnwritablePathFailsAtConstruction(): void
    {
        $this->expectException(LogWriteException::class);
        $this->expectExceptionMessage('Cannot open the log');

        new FileLogger(sys_get_temp_dir() . '/eppresso-missing-' . bin2hex(random_bytes(4)) . '/epp.log');
    }

    public function testWriteFailureIsNotSilent(): void
    {
        $logger = new FileLogger($this->path);
        chmod($this->path, 0400);
        if (is_writable($this->path)) {
            self::markTestSkipped('The file stays writable (e.g. running as root).');
        }

        $this->expectException(LogWriteException::class);

        $logger->error('lost');
    }

    public function testStreamsAreAccepted(): void
    {
        $logger = new FileLogger('php://memory');
        $logger->info('to memory');

        $this->expectNotToPerformAssertions();
    }
}
