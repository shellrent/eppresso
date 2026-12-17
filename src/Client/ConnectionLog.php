<?php

declare(strict_types=1);

namespace Eppresso\Client;

use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\EppParseException;
use Eppresso\Exception\ItReasonCodeException;
use Eppresso\Log\Redactor;
use Eppresso\Response\Session\LoginResponse;
use Eppresso\Xml\XmlParser;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * The log records of an EppConnection: every record carries the registry and the endpoint, and
 * passes through the Redactor. A failing logger never interrupts a command: the failure is
 * reported with error_log().
 *
 * @internal
 */
final readonly class ConnectionLog
{
    /** Longest HTTP error body in an error record. */
    private const int MAX_BODY_LENGTH = 4096;

    private string $endpoint;

    public function __construct(
        private ?LoggerInterface $logger,
        private Redactor $redactor,
        private string $registry,
        string $endpoint,
    ) {
        $this->endpoint = $redactor->url($endpoint);
    }

    /**
     * The context of a request: the command (e.g. "domain:info") and its clTRID.
     *
     * @return array<string, mixed>
     */
    public static function requestContext(string $requestXml): array
    {
        return ['command' => self::commandName($requestXml), 'clTRID' => self::clTRID($requestXml)];
    }

    /**
     * A debug record with the complete exchange, redacted.
     *
     * @param array<string, mixed>                   $context
     * @param array<array-key, string|array<string>> $requestHeaders
     * @param array<array-key, string|array<string>> $responseHeaders
     */
    public function exchange(
        array $context,
        string $requestXml,
        ?string $responseBody,
        array $requestHeaders = [],
        array $responseHeaders = [],
    ): void {
        if ($this->logger === null) {
            return;
        }

        $this->write(LogLevel::DEBUG, 'EPP exchange', $context + [
            'requestHeaders'  => $this->redactor->headers($requestHeaders),
            'request'         => $this->redactor->xml($requestXml),
            'responseHeaders' => $this->redactor->headers($responseHeaders),
            'response'        => $responseBody !== null ? $this->redactor->xml($responseBody) : null,
        ]);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function info(string $message, array $context): void
    {
        $this->write(LogLevel::INFO, $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function warning(string $message, array $context): void
    {
        $this->write(LogLevel::WARNING, $message, $context);
    }

    /**
     * An error record; the message is redacted.
     *
     * @param array<string, mixed> $context
     */
    public function error(string $message, array $context): void
    {
        $this->write(LogLevel::ERROR, $this->redactor->text($message), $context);
    }

    /**
     * The loginSec events of a refused login (RFC 8807), such as an expired password, at error
     * level: they explain the failure better than the result code. Events that cannot be read
     * are left out, so the error of the login is never replaced.
     *
     * @param array<string, mixed> $context
     */
    public function refusedLoginEvents(XmlParser $parser, array $context): void
    {
        try {
            $events = LoginResponse::loginSecEventsFrom($parser);
        } catch (EppParseException) {
            return;
        }

        foreach ($events as $event) {
            $this->error($event->describe(), $context);
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    public function httpError(int $statusCode, string $body, array $context): void
    {
        $this->error(sprintf('EPP server returned HTTP %d', $statusCode), $context + [
            'responseBody' => substr($this->redactor->xml($body), 0, self::MAX_BODY_LENGTH),
        ]);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function commandError(EppCommandException $exception, array $context): void
    {
        $isIt = $exception instanceof ItReasonCodeException;

        $this->error('EPP command failed: ' . $exception->getMessage(), [
            'resultCode' => $exception->resultCode,
            'resultMsg'  => $exception->resultMsg,
            'reasonCode' => $isIt ? $exception->reasonCode : null,
            'reasons'    => $exception->getReasons(),
            'results'    => count($exception->results) > 1 ? count($exception->results) : null,
            'wrongValue' => $isIt && $exception->wrongValue !== null
                ? $this->redactor->wrongValue($exception->wrongValue)
                : null,
            'svTRID'     => $exception->svTRID,
        ] + $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function write(string $level, string $message, array $context): void
    {
        if ($this->logger === null) {
            return;
        }

        $context = array_filter(
            ['registry' => $this->registry, 'endpoint' => $this->endpoint] + $context,
            static fn (mixed $value): bool => $value !== null && $value !== [],
        );

        try {
            $this->logger->log($level, $message, $context);
        } catch (\Throwable $e) {
            error_log(sprintf('eppresso: the logger failed: %s: %s', $e::class, $e->getMessage()));
        }
    }

    /**
     * "domain:info", "login", "poll", "hello": the command element, with the prefix of the
     * object element it contains.
     */
    private static function commandName(string $xml): string
    {
        if (preg_match('~<command\b[^>]*>\s*<([\w-]+)\b[^>]*?(/?)>~', $xml, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return preg_match('~<hello\s*/?>~', $xml) === 1 ? 'hello' : 'unknown';
        }

        $verb = $match[1][0];
        if ($match[2][0] === '/') {
            return $verb;
        }

        $offset = $match[0][1] + strlen($match[0][0]);

        return preg_match('~\G\s*<([\w.-]+):[\w-]+~', $xml, $object, 0, $offset) === 1
            ? $object[1] . ':' . $verb
            : $verb;
    }

    private static function clTRID(string $xml): ?string
    {
        if (preg_match('~<clTRID\b[^>]*>(.*?)</clTRID>~is', $xml, $matches) !== 1) {
            return null;
        }

        $clTRID = trim($matches[1]);

        return $clTRID !== '' ? $clTRID : null;
    }
}
