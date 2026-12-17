<?php

declare(strict_types=1);

namespace Eppresso\Transport;

use Eppresso\Exception\EppConcurrencyException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppOutcomeUnknownException;

/**
 * Moves EPP messages to the server and back; knows nothing about login or commands (ADR 0001).
 */
interface TransportInterface
{
    /**
     * Opens the connection if needed. Returns the <greeting> XML that a connection-oriented
     * transport receives on connect, or null when the transport has none (HTTP).
     *
     * @throws EppConnectionException
     */
    public function connect(): ?string;

    /**
     * Sends one EPP message and returns the reply.
     *
     * @throws EppConcurrencyException    No concurrency slot became free in time; nothing was sent.
     * @throws EppOutcomeUnknownException The message may have reached the server, but no reply was
     *                                    read (timeout, connection closed while reading).
     * @throws EppConnectionException     The message was not sent, or the server answered with a
     *                                    transport error (e.g. an HTTP status other than 200).
     */
    public function send(string $xml): TransportReply;

    public function close(): void;

    public function isConnected(): bool;
}
