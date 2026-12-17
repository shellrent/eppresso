<?php

declare(strict_types=1);

namespace Eppresso\Tests\Support\Log;

use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * Keeps the records in memory for assertions, or fails on demand. $message has no native type, as in FileLogger,
 * to work with every psr/log version and with the PECL psr extension.
 */
final class ArrayLogger implements LoggerInterface
{
    /** @var list<array{level: string, message: string, context: array<string, mixed>}> */
    public array $records = [];

    /**
     * @param \Throwable|null $failWith Thrown by every record, to test a failing logger.
     */
    public function __construct(
        private readonly ?\Throwable $failWith = null,
    ) {
    }

    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    public function emergency($message, array $context = []): void
    {
        $this->log(LogLevel::EMERGENCY, $message, $context);
    }

    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    public function alert($message, array $context = []): void
    {
        $this->log(LogLevel::ALERT, $message, $context);
    }

    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    public function critical($message, array $context = []): void
    {
        $this->log(LogLevel::CRITICAL, $message, $context);
    }

    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    public function error($message, array $context = []): void
    {
        $this->log(LogLevel::ERROR, $message, $context);
    }

    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    public function warning($message, array $context = []): void
    {
        $this->log(LogLevel::WARNING, $message, $context);
    }

    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    public function notice($message, array $context = []): void
    {
        $this->log(LogLevel::NOTICE, $message, $context);
    }

    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    public function info($message, array $context = []): void
    {
        $this->log(LogLevel::INFO, $message, $context);
    }

    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    public function debug($message, array $context = []): void
    {
        $this->log(LogLevel::DEBUG, $message, $context);
    }

    /**
     * @param mixed                $level
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    public function log($level, $message, array $context = []): void
    {
        if ($this->failWith !== null) {
            throw $this->failWith;
        }

        $this->records[] = [
            'level'   => is_string($level) ? $level : '',
            'message' => (string) $message,
            'context' => $context,
        ];
    }

    /**
     * @return list<array{level: string, message: string, context: array<string, mixed>}>
     */
    public function at(string $level): array
    {
        return array_values(array_filter($this->records, static fn (array $r): bool => $r['level'] === $level));
    }

    /**
     * Every record as text, to look for what must not be logged.
     */
    public function dump(): string
    {
        return (string) json_encode($this->records, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
