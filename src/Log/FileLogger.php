<?php

declare(strict_types=1);

namespace Eppresso\Log;

use Psr\Log\InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * A small PSR-3 logger that appends to a file or PHP stream, for applications without their own
 * logging. Each record is one line: an ISO 8601 UTC timestamp, the level, the message (with
 * {placeholders} replaced from the context) and the context as JSON. Context strings on several
 * lines or with markup, such as the XML of the debug records, follow the line as blocks.
 *
 * Write failures throw LogWriteException; the EPP clients catch it and report it with
 * error_log(), so that a failing log never interrupts a command.
 *
 * $message has no native type so that the class works with psr/log 1 to 3 and with the PECL
 * psr extension, which declares the interface without types.
 */
final class FileLogger implements LoggerInterface
{
    private const array SEVERITY = [
        LogLevel::DEBUG     => 0,
        LogLevel::INFO      => 1,
        LogLevel::NOTICE    => 2,
        LogLevel::WARNING   => 3,
        LogLevel::ERROR     => 4,
        LogLevel::CRITICAL  => 5,
        LogLevel::ALERT     => 6,
        LogLevel::EMERGENCY => 7,
    ];

    private readonly int $minSeverity;

    /**
     * @param string $path     File path or PHP stream (e.g. php://stderr).
     * @param string $minLevel Lowest level written (a Psr\Log\LogLevel constant).
     * @throws \InvalidArgumentException If the level is unknown.
     * @throws LogWriteException         If the file cannot be opened for writing.
     */
    public function __construct(
        private readonly string $path,
        string $minLevel = LogLevel::DEBUG,
    ) {
        $this->minSeverity = self::severity($minLevel);
        // Fail at configuration time, not at the first record.
        $this->write('');
    }

    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     * @throws LogWriteException
     */
    public function emergency($message, array $context = []): void
    {
        $this->log(LogLevel::EMERGENCY, $message, $context);
    }

    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     * @throws LogWriteException
     */
    public function alert($message, array $context = []): void
    {
        $this->log(LogLevel::ALERT, $message, $context);
    }

    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     * @throws LogWriteException
     */
    public function critical($message, array $context = []): void
    {
        $this->log(LogLevel::CRITICAL, $message, $context);
    }

    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     * @throws LogWriteException
     */
    public function error($message, array $context = []): void
    {
        $this->log(LogLevel::ERROR, $message, $context);
    }

    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     * @throws LogWriteException
     */
    public function warning($message, array $context = []): void
    {
        $this->log(LogLevel::WARNING, $message, $context);
    }

    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     * @throws LogWriteException
     */
    public function notice($message, array $context = []): void
    {
        $this->log(LogLevel::NOTICE, $message, $context);
    }

    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     * @throws LogWriteException
     */
    public function info($message, array $context = []): void
    {
        $this->log(LogLevel::INFO, $message, $context);
    }

    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     * @throws LogWriteException
     */
    public function debug($message, array $context = []): void
    {
        $this->log(LogLevel::DEBUG, $message, $context);
    }

    /**
     * @param mixed                $level
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     * @throws InvalidArgumentException If the level is unknown.
     * @throws LogWriteException        If the record cannot be written.
     */
    public function log($level, $message, array $context = []): void
    {
        $level = is_string($level) ? $level : '';
        if (self::severity($level) < $this->minSeverity) {
            return;
        }

        $inline = [];
        $blocks = '';
        foreach ($context as $key => $value) {
            $text = is_string($value) ? $value : null;
            if ($text !== null && (str_contains($text, "\n") || str_starts_with(ltrim($text), '<'))) {
                $blocks .= sprintf("--- %s ---\n%s\n", $key, rtrim($text));
            } else {
                $inline[$key] = self::normalize($value);
            }
        }

        $line = sprintf(
            '%s %s %s',
            (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.v\Z'),
            strtoupper($level),
            self::interpolate((string) $message, $context),
        );
        if ($inline !== []) {
            $line .= ' ' . json_encode(
                $inline,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
                | JSON_PARTIAL_OUTPUT_ON_ERROR,
            );
        }

        $this->write($line . "\n" . $blocks);
    }

    /**
     * @throws InvalidArgumentException
     */
    private static function severity(string $level): int
    {
        return self::SEVERITY[$level] ?? throw new InvalidArgumentException(sprintf('Unknown log level "%s".', $level));
    }

    /**
     * @param array<string, mixed> $context
     */
    private static function interpolate(string $message, array $context): string
    {
        $replacements = [];
        foreach ($context as $key => $value) {
            if (is_scalar($value) || $value instanceof \Stringable) {
                $replacements['{' . $key . '}'] = (string) $value;
            }
        }

        return strtr($message, $replacements);
    }

    private static function normalize(mixed $value): mixed
    {
        return match (true) {
            $value instanceof \Throwable         => sprintf('%s: %s', $value::class, $value->getMessage()),
            $value instanceof \DateTimeInterface => $value->format(\DateTimeInterface::ATOM),
            $value instanceof \Stringable        => (string) $value,
            is_array($value)                     => array_map(self::normalize(...), $value),
            is_object($value)                    => $value::class,
            is_resource($value)                  => 'resource',
            default                              => $value,
        };
    }

    /**
     * @throws LogWriteException
     */
    private function write(string $data): void
    {
        $handle = @fopen($this->path, 'a');
        if ($handle === false) {
            throw new LogWriteException(sprintf('Cannot open the log "%s": %s', $this->path, self::lastError()));
        }

        try {
            if (!flock($handle, LOCK_EX) && !str_starts_with($this->path, 'php://')) {
                throw new LogWriteException(sprintf('Cannot lock the log "%s".', $this->path));
            }

            if ($data !== '' && @fwrite($handle, $data) !== strlen($data)) {
                throw new LogWriteException(sprintf('Cannot write the log "%s": %s', $this->path, self::lastError()));
            }
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private static function lastError(): string
    {
        return error_get_last()['message'] ?? 'unknown error';
    }
}
