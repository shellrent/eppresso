<?php

declare(strict_types=1);

namespace Eppresso\Transport;

use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppOutcomeUnknownException;

/**
 * EPP over TCP/TLS (RFC 5734): EURid, .it.com and the gTLD registries.
 *
 * The server sends a <greeting> as soon as the connection is open. Every message, in both
 * directions, starts with a 32-bit big-endian length in bytes that includes the 4-byte header.
 * Lengths are byte counts (strlen), never character counts, and reads and writes loop until the
 * whole message has gone through: a TLS stream may transfer fewer bytes per call.
 *
 * The connection belongs to the process that opened it. Logging in, keeping the session alive and
 * logging out are the job of the session; after a <logout> the server closes the connection.
 */
final class TlsStreamTransport implements TransportInterface
{
    private const int HEADER_LENGTH = 4;
    private const int CHUNK = 65536;

    /** @var resource|null */
    private $stream = null;

    public function __construct(
        private readonly TlsOptions $options,
    ) {
    }

    public function __destruct()
    {
        $this->close();
    }

    /**
     * Opens the connection, completes the TLS handshake and returns the <greeting> the server
     * sends. Returns null when the connection is already open.
     *
     * @throws EppConnectionException If the connection, the handshake or the greeting fails.
     */
    public function connect(): ?string
    {
        if ($this->isConnected()) {
            return null;
        }

        $endpoint = sprintf('%s:%d', $this->options->host, $this->options->port);
        $context  = stream_context_create(['ssl' => $this->options->sslContext()]);
        $errno    = 0;
        $errstr   = '';
        $stream   = @stream_socket_client(
            'tcp://' . $endpoint,
            $errno,
            $errstr,
            $this->options->connectTimeout,
            STREAM_CLIENT_CONNECT,
            $context,
        );
        if ($stream === false) {
            throw new EppConnectionException(sprintf('Cannot connect to %s: %s (%d).', $endpoint, $errstr, $errno));
        }

        try {
            self::setTimeout($stream, $this->options->connectTimeout);
            if (@stream_socket_enable_crypto($stream, true, TlsOptions::cryptoMethod()) !== true) {
                throw new \RuntimeException('TLS handshake failed: ' . self::lastError());
            }

            $greeting = $this->readMessage($stream);
        } catch (\RuntimeException $e) {
            fclose($stream);

            throw new EppConnectionException(
                message:  sprintf('Cannot open the EPP session with %s: %s', $endpoint, $e->getMessage()),
                previous: $e,
            );
        }

        $this->stream = $stream;

        return $greeting;
    }

    /**
     * @throws EppConnectionException     Not connected, the server closed the connection while idle,
     *                                    or the message is too large: nothing was sent.
     * @throws EppOutcomeUnknownException The message was sent, entirely or in part, but no valid answer
     *                                    was read; the connection is closed.
     */
    public function send(string $xml): TransportReply
    {
        $length = strlen($xml) + self::HEADER_LENGTH;
        if ($length > $this->options->maxMessageSize) {
            throw new EppConnectionException(sprintf(
                'The message is %d bytes, more than the limit of %d.',
                $length,
                $this->options->maxMessageSize,
            ));
        }

        if (!$this->isConnected() || $this->stream === null) {
            throw new EppConnectionException('The EPP connection is not open.');
        }
        $stream = $this->stream;

        $written = $this->writeAll($stream, pack('N', $length) . $xml);
        if ($written < $length) {
            $this->close();

            throw $written === 0
                ? new EppConnectionException('The EPP connection was closed before sending.')
                : new EppOutcomeUnknownException(sprintf(
                    'The EPP connection failed after sending %d of %d bytes.',
                    $written,
                    $length,
                ));
        }

        try {
            $answer = $this->readMessage($stream);
        } catch (\RuntimeException $e) {
            $this->close();

            throw new EppOutcomeUnknownException(
                message:  'No answer from the EPP server: ' . $e->getMessage(),
                previous: $e,
            );
        }

        return new TransportReply($answer, ['bytes' => strlen($answer) + self::HEADER_LENGTH]);
    }

    public function close(): void
    {
        if ($this->stream !== null) {
            @fclose($this->stream);
            $this->stream = null;
        }
    }

    /**
     * Whether the connection is open. An idle connection with something to read has been closed
     * by the server (EOF or TLS close_notify) or is out of step with the protocol: in both cases it
     * is closed here and not used again.
     */
    public function isConnected(): bool
    {
        if ($this->stream === null) {
            return false;
        }
        if (feof($this->stream)) {
            $this->close();

            return false;
        }

        $read   = [$this->stream];
        $write  = null;
        $except = null;
        $ready  = @stream_select($read, $write, $except, 0);
        if ($ready === 0) {
            return true;
        }
        if ($ready === false) {
            $this->close();

            return false;
        }

        // Readable while idle: TLS records without application data (e.g. a TLS 1.3 session
        // ticket) leave the connection usable; EOF or unexpected data do not.
        stream_set_blocking($this->stream, false);
        $data = @fread($this->stream, self::CHUNK);
        stream_set_blocking($this->stream, true);

        if ($data === '' && !feof($this->stream)) {
            return true;
        }

        $this->close();

        return false;
    }

    /**
     * Reads one message: the header, then the rest, within readTimeout.
     *
     * @param resource $stream
     * @throws \RuntimeException On timeout, end of stream or an invalid header.
     */
    private function readMessage($stream): string
    {
        $deadline = microtime(true) + $this->options->readTimeout;
        $header   = unpack('Nlength', $this->readExactly($stream, self::HEADER_LENGTH, $deadline));
        $length   = is_array($header) && is_int($header['length']) ? $header['length'] : 0;

        if ($length <= self::HEADER_LENGTH) {
            throw new \RuntimeException(sprintf('invalid message length %d', $length));
        }
        if ($length > $this->options->maxMessageSize) {
            throw new \RuntimeException(sprintf(
                'message of %d bytes, more than the limit of %d',
                $length,
                $this->options->maxMessageSize,
            ));
        }

        return $this->readExactly($stream, $length - self::HEADER_LENGTH, $deadline);
    }

    /**
     * @param resource $stream
     * @throws \RuntimeException
     */
    private function readExactly($stream, int $length, float $deadline): string
    {
        $data = '';
        while (strlen($data) < $length) {
            $remaining = $deadline - microtime(true);
            if ($remaining <= 0) {
                throw new \RuntimeException(sprintf('timed out after %d of %d bytes', strlen($data), $length));
            }
            self::setTimeout($stream, $remaining);

            $chunk = @fread($stream, max(1, min(self::CHUNK, $length - strlen($data))));
            if ($chunk === false || $chunk === '') {
                if (feof($stream)) {
                    throw new \RuntimeException(sprintf(
                        'connection closed after %d of %d bytes',
                        strlen($data),
                        $length,
                    ));
                }

                continue; // timed out (checked at the top) or TLS records without data
            }

            $data .= $chunk;
        }

        return $data;
    }

    /**
     * Writes $data within writeTimeout and returns the bytes written.
     *
     * @param resource $stream
     */
    private function writeAll($stream, string $data): int
    {
        $deadline = microtime(true) + $this->options->writeTimeout;
        $written  = 0;

        while ($written < strlen($data)) {
            $remaining = $deadline - microtime(true);
            if ($remaining <= 0 || feof($stream)) {
                break;
            }
            self::setTimeout($stream, $remaining);

            $bytes = @fwrite($stream, substr($data, $written, self::CHUNK));
            if ($bytes === false) {
                break;
            }
            if ($bytes === 0 && stream_get_meta_data($stream)['timed_out']) {
                break;
            }

            $written += $bytes;
        }

        return $written;
    }

    /**
     * @param resource $stream
     */
    private static function setTimeout($stream, float $seconds): void
    {
        $whole = (int) floor($seconds);
        stream_set_timeout($stream, $whole, (int) (($seconds - $whole) * 1_000_000));
    }

    private static function lastError(): string
    {
        $message = error_get_last()['message'] ?? 'unknown error';

        return preg_replace('/^stream_socket_enable_crypto\(\): /', '', $message) ?? $message;
    }
}
