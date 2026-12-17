<?php

declare(strict_types=1);

namespace Eppresso\Client;

use Eppresso\Client\Profile\RegistryProfileInterface;
use Eppresso\Client\Session\ConnectionSession;
use Eppresso\Client\Session\SessionInterface;
use Eppresso\Client\Session\SharedHttpSession;
use Eppresso\Command\AbstractCommand;
use Eppresso\Command\ClTrid\ClTridGeneratorInterface;
use Eppresso\Command\CommandInterface;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\RequestExtension;
use Eppresso\Command\Session\Dto\LoginData;
use Eppresso\Concurrency\ConcurrencyLimiterInterface;
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\EppConcurrencyException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppOutcomeUnknownException;
use Eppresso\Exception\EppParseException;
use Eppresso\Exception\EppSessionException;
use Eppresso\Log\Redactor;
use Eppresso\Response\ResponseInterface;
use Eppresso\Response\Session\GreetingResponse;
use Eppresso\Response\Session\LoginResponse;
use Eppresso\Session\InMemorySessionStore;
use Eppresso\Session\SessionState;
use Eppresso\Session\SessionStoreInterface;
use Eppresso\Transport\HttpTransport;
use Eppresso\Transport\TlsOptions;
use Eppresso\Transport\TlsStreamTransport;
use Eppresso\Xml\XmlParser;
use Psr\Http\Client\ClientInterface;
use Psr\Log\LoggerInterface;

/**
 * The core shared by every EPP client: checks commands against the registry profile, sends them
 * through a session strategy and maps the answers to typed responses or exceptions (ADR 0001).
 *
 * The transport moves the messages; the session decides when to log in. overHttp(): HttpTransport
 * with SharedHttpSession, the cookie session kept in a SessionStoreInterface and shared by the
 * processes of the host (Registro.it). overTls(): TlsStreamTransport with ConnectionSession, a
 * session bound to a connection of this process (EURid, .it.com, gTLDs). The clients compose a
 * connection and expose the typed operations their registry supports.
 */
final class EppConnection
{
    private ?ClTridGeneratorInterface $clTridGenerator = null;

    private function __construct(
        private readonly RegistryProfileInterface $profile,
        private readonly SessionInterface $session,
    ) {
    }

    /**
     * Rejects at construction a password that every login would send in vain.
     *
     * @throws \InvalidArgumentException
     */
    private static function assertValidPassword(
        RegistryProfileInterface $profile,
        #[\SensitiveParameter]
        string $password,
    ): void {
        LoginData::assertValidPassword('password', $password, $profile->usesLoginSec());
    }

    /**
     * A connection over HTTP(S) with a shared cookie session (Registro.it).
     *
     * @param RegistryProfileInterface         $profile            Registry-specific behaviour.
     * @param string                           $baseUrl            EPP server URL (e.g. https://epp.nic.it).
     * @param string                           $login              Registrar login ID.
     * @param string                           $password           EPP password.
     * @param SessionStoreInterface|null       $sessionStore       Where the session is kept; defaults to
     *                                                             memory (one process). Use
     *                                                             FileSessionStore::forEndpoint() to share it
     *                                                             between processes.
     * @param int                              $sessionTimeout     Seconds of inactivity after which the client
     *                                                             logs in again before sending; keep it below
     *                                                             the server timeout.
     * @param HttpOptions|null                 $httpOptions        Options of the default HTTP client.
     * @param ClientInterface|null             $httpClient         Any PSR-18 client instead of the default
     *                                                             Guzzle client; it must not manage cookies.
     * @param LoggerInterface|null             $logger             PSR-3 logger: exchanges at debug, sessions at
     *                                                             info, login warnings at warning, failures at
     *                                                             error.
     * @param Redactor|null                    $redactor           What the log hides; secrets always, personal
     *                                                             data with new Redactor(maskPersonalData: true).
     * @param ConcurrencyLimiterInterface|null $concurrencyLimiter Limit of the requests in flight across
     *                                                             processes; each request then closes its
     *                                                             connection.
     * @throws \InvalidArgumentException If the password would be refused (see LoginData::assertValidPassword()).
     */
    public static function overHttp(
        RegistryProfileInterface $profile,
        string $baseUrl,
        string $login,
        #[\SensitiveParameter]
        string $password,
        ?SessionStoreInterface $sessionStore = null,
        int $sessionTimeout = 240,
        ?HttpOptions $httpOptions = null,
        ?ClientInterface $httpClient = null,
        ?LoggerInterface $logger = null,
        ?Redactor $redactor = null,
        ?ConcurrencyLimiterInterface $concurrencyLimiter = null,
    ): self {
        self::assertValidPassword($profile, $password);

        $log       = new ConnectionLog($logger, $redactor ?? new Redactor(), $profile->name(), $baseUrl);
        $transport = new HttpTransport($baseUrl, $httpClient, $httpOptions, $concurrencyLimiter);

        return new self($profile, new SharedHttpSession(
            transport:      $transport,
            exchanger:      new Exchanger($transport, $profile, $log),
            profile:        $profile,
            login:          $login,
            password:       $password,
            sessionStore:   $sessionStore ?? new InMemorySessionStore(),
            sessionTimeout: $sessionTimeout,
        ));
    }

    /**
     * A connection over TCP/TLS (RFC 5734) whose EPP session is the connection (EURid, .it.com,
     * gTLDs): it opens on the first command and lasts until close() or the end of the process.
     *
     * @param RegistryProfileInterface         $profile           Registry-specific behaviour.
     * @param TlsOptions                       $tls               Host, port, timeouts, certificates.
     * @param string                           $login             Registrar login ID.
     * @param string                           $password          EPP password (the API key for .it.com).
     * @param ConcurrencyLimiterInterface|null $connectionLimiter Limit of the connections of the account
     *                                                            across processes, held from connect to close
     *                                                            (e.g. FileSemaphore::forAccount()).
     * @param int                              $keepAliveAfter    Seconds of inactivity after which a <hello>
     *                                                            precedes the next command.
     * @param LoggerInterface|null             $logger            PSR-3 logger.
     * @param Redactor|null                    $redactor          What the log hides.
     * @throws \InvalidArgumentException If the password would be refused (see LoginData::assertValidPassword()).
     */
    public static function overTls(
        RegistryProfileInterface $profile,
        TlsOptions $tls,
        string $login,
        #[\SensitiveParameter]
        string $password,
        ?ConcurrencyLimiterInterface $connectionLimiter = null,
        int $keepAliveAfter = 240,
        ?LoggerInterface $logger = null,
        ?Redactor $redactor = null,
    ): self {
        self::assertValidPassword($profile, $password);

        $endpoint  = sprintf('tls://%s:%d', $tls->host, $tls->port);
        $log       = new ConnectionLog($logger, $redactor ?? new Redactor(), $profile->name(), $endpoint);
        $transport = new TlsStreamTransport($tls);

        return new self($profile, new ConnectionSession(
            transport:      $transport,
            exchanger:      new Exchanger($transport, $profile, $log),
            profile:        $profile,
            login:          $login,
            password:       $password,
            limiter:        $connectionLimiter,
            keepAliveAfter: $keepAliveAfter,
        ));
    }

    /**
     * Executes a command on the session and returns its typed response.
     *
     * When the server answers that the session is not open (see
     * RegistryProfileInterface::isSessionNotOpen()), the connection logs in again, or reuses
     * the session opened meanwhile by another process, and sends the command once more: the
     * server did not execute it.
     *
     * @template TResponse of ResponseInterface
     * @param CommandInterface<TResponse> $command
     * @return TResponse
     * @throws \InvalidArgumentException  If the registry does not accept the command.
     * @throws EppOutcomeUnknownException If the connection failed after the command may have reached
     *                                    the server: check its effect before repeating it.
     * @throws EppConnectionException     On other transport errors; the command was not executed.
     * @throws EppConcurrencyException    If no concurrency slot becomes free in time.
     * @throws EppCommandException        On EPP application errors (result code >= 2000).
     * @throws EppParseException          If the response is malformed or lacks a mandatory field.
     * @throws EppSessionException        If the session store fails.
     */
    public function execute(CommandInterface $command): ResponseInterface
    {
        $command = $this->prepare($command);

        return $command->parseResponse($this->send($command));
    }

    /**
     * Executes a command and returns the parsed XML, for registry clients that build their own
     * response class and for advanced use.
     *
     * @param CommandInterface<ResponseInterface> $command
     * @throws \InvalidArgumentException  If the registry does not accept the command.
     * @throws EppOutcomeUnknownException If the connection failed after the command may have reached
     *                                    the server.
     * @throws EppConnectionException     On other transport errors.
     * @throws EppConcurrencyException    If no concurrency slot becomes free in time.
     * @throws EppCommandException        On EPP application errors (result code >= 2000).
     * @throws EppParseException          If the response XML is malformed.
     * @throws EppSessionException        If the session store fails.
     */
    public function executeRaw(CommandInterface $command): XmlParser
    {
        return $this->send($this->prepare($command));
    }

    /**
     * Commands get their clTRID from the generator, if any, from now on.
     */
    public function useClTridGenerator(?ClTridGeneratorInterface $generator): void
    {
        $this->clTridGenerator = $generator;
        $this->session->useClTridGenerator($generator);
    }

    /**
     * The services declared at login (see SessionInterface::declaredServices()).
     *
     * @return array{objURIs: list<string>, extURIs: list<string>}
     */
    public function declaredServices(): array
    {
        return $this->session->declaredServices();
    }

    /**
     * Gives the command its clTRID and the extensions the registry wants.
     *
     * @template TCommand of CommandInterface<ResponseInterface>
     * @param TCommand $command
     * @return TCommand
     * @throws \InvalidArgumentException If the registry cannot extend the command.
     */
    private function prepare(CommandInterface $command): CommandInterface
    {
        if ($this->clTridGenerator !== null && $command instanceof AbstractCommand) {
            $command->assignClTRID($this->clTridGenerator);
        }

        if ($command instanceof ExtensibleCommand) {
            $missing = array_values(array_filter(
                $this->profile->requestExtensions($command),
                static fn (RequestExtension $extension): bool => !$command->hasExtension($extension->namespace()),
            ));
            if ($missing !== []) {
                $command = $command->withExtension(...$missing);
            }
        }

        return $command;
    }

    /**
     * @param CommandInterface<ResponseInterface> $command
     * @throws \InvalidArgumentException|EppOutcomeUnknownException|EppConnectionException
     * @throws EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    private function send(CommandInterface $command): XmlParser
    {
        $this->profile->assertCommandAllowed($command);

        return $this->session->send($command->toXml(), $command->isRetrySafe());
    }

    /**
     * Sends a <hello> outside the session and returns the server's <greeting>.
     *
     * @throws EppConnectionException  On transport errors.
     * @throws EppConcurrencyException If no concurrency slot becomes free in time.
     * @throws EppParseException       If the greeting XML is malformed.
     */
    public function hello(): GreetingResponse
    {
        return $this->session->hello();
    }

    /**
     * Sends a <hello> on the current session, logging in first if needed, to keep an idle
     * session open.
     *
     * @throws EppConnectionException  On transport errors.
     * @throws EppConcurrencyException If no concurrency slot becomes free in time.
     * @throws EppCommandException     If a needed login fails.
     * @throws EppParseException       If a response is malformed.
     * @throws EppSessionException     If the session store fails.
     */
    public function keepAlive(): GreetingResponse
    {
        return $this->session->keepAlive();
    }

    /**
     * Opens a new session, replacing the stored one, and returns the login response.
     *
     * @throws EppConnectionException  On transport errors.
     * @throws EppConcurrencyException If no concurrency slot becomes free in time.
     * @throws EppCommandException     If the server rejects the login.
     * @throws EppParseException       If the response XML is malformed.
     * @throws EppSessionException     If the session store fails.
     */
    public function login(): LoginResponse
    {
        return $this->session->login();
    }

    /**
     * Changes the registrar password with a login carrying <newPW> (RFC 5730 §2.9.1.1). The login
     * opens a new session, which replaces the stored one, and this connection uses the new
     * password for its next logins. Other processes keep using the shared session, but their
     * configured password is now wrong: update the stored credentials before their next login.
     *
     * @throws \InvalidArgumentException If the registry would refuse the new password.
     * @throws EppConnectionException    On transport errors.
     * @throws EppConcurrencyException   If no concurrency slot becomes free in time.
     * @throws EppCommandException       If the server rejects the login or the new password.
     * @throws EppParseException         If the response XML is malformed.
     * @throws EppSessionException       If the session store fails.
     */
    public function changePassword(#[\SensitiveParameter] string $newPassword): LoginResponse
    {
        return $this->session->changePassword($newPassword);
    }

    /**
     * The response of the last login made by this connection, automatic or explicit; null
     * before the first one. A login made by another process sharing the session store is not
     * seen here.
     */
    public function getLastLoginResponse(): ?LoginResponse
    {
        return $this->session->getLastLoginResponse();
    }

    /**
     * Closes the stored session on the server; with a shared store, for every process.
     *
     * @throws EppConnectionException  On transport errors.
     * @throws EppConcurrencyException If no concurrency slot becomes free in time.
     * @throws EppSessionException     If the session store fails.
     */
    public function logout(): void
    {
        $this->session->logout();
    }

    /**
     * Keeps a credit of the registrar reported by a poll message in the session state, where
     * every process sharing the session store reads it, and logs it (warning when $low).
     *
     * @throws EppSessionException If the session store fails.
     */
    public function rememberCredit(string $amount, string $event, bool $low): void
    {
        $this->session->rememberCredit($amount, $event, $low);
    }

    /**
     * Returns the current session state.
     *
     * @throws EppSessionException If the session store fails.
     */
    public function getSessionState(): SessionState
    {
        return $this->session->getSessionState();
    }

    /**
     * Releases what this process holds: over TCP, logs out and closes the connection (also done
     * when the connection is destroyed); over HTTP the shared session stays for the other
     * processes.
     *
     * @throws EppConnectionException  On transport errors.
     * @throws EppConcurrencyException If no concurrency slot becomes free in time.
     * @throws EppSessionException     If the session store fails.
     */
    public function close(): void
    {
        $this->session->close();
    }
}
