<?php

declare(strict_types=1);

namespace Eppresso\Client\Session;

use Eppresso\Command\ClTrid\ClTridGeneratorInterface;
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\EppConcurrencyException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppParseException;
use Eppresso\Exception\EppSessionException;
use Eppresso\Response\Session\GreetingResponse;
use Eppresso\Response\Session\LoginResponse;
use Eppresso\Session\SessionState;
use Eppresso\Xml\XmlParser;

/**
 * When to log in, keep the session alive and log in again (ADR 0001): SharedHttpSession for the
 * cookie session of Registro.it, a connection-bound session for the TCP registries.
 */
interface SessionInterface
{
    /**
     * Sends a command on a logged-in session, logging in first when needed, and returns the
     * successful response.
     *
     * @param bool $retrySafe Whether the command may be sent again when its outcome is unknown.
     * @throws EppConnectionException  On transport errors (EppOutcomeUnknownException when the
     *                                 command may have reached the server).
     * @throws EppConcurrencyException If no concurrency slot becomes free in time.
     * @throws EppCommandException     On EPP errors (result code >= 2000).
     * @throws EppParseException       If a response is malformed.
     * @throws EppSessionException     If the session store fails.
     */
    public function send(string $requestXml, bool $retrySafe): XmlParser;

    /**
     * Sends a <hello> and returns the <greeting>, without logging in.
     *
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     * @throws EppParseException
     */
    public function hello(): GreetingResponse;

    /**
     * Sends a <hello> on the session, logging in first if needed, to keep it open.
     *
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     * @throws EppCommandException
     * @throws EppParseException
     * @throws EppSessionException
     */
    public function keepAlive(): GreetingResponse;

    /**
     * Opens a new session now and returns the login response. The current session is closed
     * first, so the registrar never has one more session open on the server.
     *
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     * @throws EppCommandException
     * @throws EppParseException
     * @throws EppSessionException
     */
    public function login(): LoginResponse;

    /**
     * Logs in with <newPW> and uses the new password from then on.
     *
     * @throws \InvalidArgumentException If the registry would refuse the new password.
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     * @throws EppCommandException
     * @throws EppParseException
     * @throws EppSessionException
     */
    public function changePassword(#[\SensitiveParameter] string $newPassword): LoginResponse;

    /**
     * The response of the last login made by this session, automatic or explicit.
     */
    public function getLastLoginResponse(): ?LoginResponse;

    /**
     * Closes the session on the server.
     *
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     * @throws EppSessionException
     */
    public function logout(): void;

    /**
     * @throws EppSessionException If the session store fails.
     */
    public function getSessionState(): SessionState;

    /**
     * The services declared at login: over TCP/TLS the profile services that the greeting
     * announced, over HTTP the profile services.
     *
     * @return array{objURIs: list<string>, extURIs: list<string>}
     */
    public function declaredServices(): array;

    /**
     * The generator of the clTRID of the login and logout commands, null for UUIDs.
     */
    public function useClTridGenerator(?ClTridGeneratorInterface $generator): void;

    /**
     * Keeps a credit of the registrar reported outside a login (e.g. by a poll message) in the
     * session state, and logs it: at warning level when $low, at info level otherwise.
     *
     * @param string $amount The credit as sent, a decimal string.
     * @param string $event  What reported it, for the log (e.g. the poll message text).
     * @throws EppSessionException If the session store fails.
     */
    public function rememberCredit(string $amount, string $event, bool $low): void;

    /**
     * Releases what this process holds: a connection-bound session logs out and closes the
     * connection; a shared session is left to the other processes.
     *
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     * @throws EppSessionException
     */
    public function close(): void;
}
