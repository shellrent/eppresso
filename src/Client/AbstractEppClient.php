<?php

declare(strict_types=1);

namespace Eppresso\Client;

use Eppresso\Client\Profile\RegistryProfileInterface;
use Eppresso\Command\ClTrid\ClTridGeneratorInterface;
use Eppresso\Command\CommandInterface;
use Eppresso\Command\Session\Poll;
use Eppresso\Concurrency\ConcurrencyLimiterInterface;
use Eppresso\Enum\PollOp;
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\EppConcurrencyException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppParseException;
use Eppresso\Exception\EppSessionException;
use Eppresso\Log\Redactor;
use Eppresso\Response\ResponseInterface;
use Eppresso\Response\Session\GreetingResponse;
use Eppresso\Response\Session\LoginResponse;
use Eppresso\Response\Session\PollResponse;
use Eppresso\Session\SessionState;
use Eppresso\Session\SessionStoreInterface;
use Eppresso\Transport\TlsOptions;
use Eppresso\Xml\XmlParser;
use Psr\Http\Client\ClientInterface;
use Psr\Log\LoggerInterface;

/**
 * Base of the EPP clients: composes an EppConnection configured with the registry profile and
 * exposes the session operations every registry shares. Each client adds the typed object
 * operations its registry supports, with its own DTOs; the clients do not extend each other.
 */
abstract class AbstractEppClient
{
    protected EppConnection $connection;

    /**
     * @param string                           $baseUrl            EPP server URL (e.g. https://epp.nic.it).
     * @param string                           $login              Registrar login ID.
     * @param string                           $password           EPP password.
     * @param SessionStoreInterface|null       $sessionStore       Where the session is kept; defaults to
     *                                                             memory (one process). Use
     *                                                             FileSessionStore::forEndpoint() to share it
     *                                                             between processes.
     * @param int                              $sessionTimeout     Seconds of inactivity after which the client
     *                                                             logs in again before sending.
     * @param HttpOptions|null                 $httpOptions        Timeouts, proxy and TLS of the default
     *                                                             Guzzle client.
     * @param ClientInterface|null             $httpClient         Any PSR-18 client instead of the default one;
     *                                                             it must not manage cookies.
     * @param LoggerInterface|null             $logger             PSR-3 logger (e.g. Monolog or FileLogger):
     *                                                             exchanges at debug, logins and logouts at
     *                                                             info, failures at error.
     * @param Redactor|null                    $redactor           What the log hides; secrets always, personal
     *                                                             data with new Redactor(maskPersonalData: true).
     * @param ConcurrencyLimiterInterface|null $concurrencyLimiter Optional limit of the requests in flight
     *                                                             across processes (e.g. FileSemaphore).
     * @throws \InvalidArgumentException If the password would be refused: "[LOGIN-SECURITY]", or with
     *                                   loginSec shorter than 6 characters or with irregular whitespace.
     */
    public function __construct(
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
    ) {
        $this->connection = EppConnection::overHttp(
            profile:            $this->profile(),
            baseUrl:            $baseUrl,
            login:              $login,
            password:           $password,
            sessionStore:       $sessionStore,
            sessionTimeout:     $sessionTimeout,
            httpOptions:        $httpOptions,
            httpClient:         $httpClient,
            logger:             $logger,
            redactor:           $redactor,
            concurrencyLimiter: $concurrencyLimiter,
        );
    }

    /**
     * A client over TCP/TLS (RFC 5734): EURid, .it.com and gTLDs. The EPP session is the
     * connection: it opens on the first command and lasts until close() or the end of the
     * process (one connection per PHP-FPM request; one per worker in long-lived processes).
     *
     * @param TlsOptions                       $tls               Host, port, timeouts, certificates.
     * @param string                           $login             Registrar login ID.
     * @param string                           $password          EPP password (the API key for .it.com).
     * @param ConcurrencyLimiterInterface|null $connectionLimiter Limit of the connections of the account
     *                                                            across processes, held from connect to close:
     *                                                            FileSemaphore::forAccount() with 5 slots for
     *                                                            EURid (6 allowed), 10 for .it.com.
     * @param int                              $keepAliveAfter    Seconds of inactivity after which a <hello>
     *                                                            precedes the next command (EURid: below 300).
     * @param LoggerInterface|null             $logger            PSR-3 logger.
     * @param Redactor|null                    $redactor          What the log hides.
     * @throws \InvalidArgumentException If the password would be refused: "[LOGIN-SECURITY]", or with
     *                                   loginSec shorter than 6 characters or with irregular whitespace.
     */
    public static function overTls(
        TlsOptions $tls,
        string $login,
        #[\SensitiveParameter]
        string $password,
        ?ConcurrencyLimiterInterface $connectionLimiter = null,
        int $keepAliveAfter = 240,
        ?LoggerInterface $logger = null,
        ?Redactor $redactor = null,
    ): static {
        return static::buildOverTls(
            static function (): void {
            },
            $tls,
            $login,
            $password,
            $connectionLimiter,
            $keepAliveAfter,
            $logger,
            $redactor,
        );
    }

    /**
     * Builds a client over TCP/TLS: $configure receives the new client, without its constructor,
     * to set the options profile() depends on; then the connection is created. Clients with
     * options of their own override overTls() and call it.
     *
     * @param \Closure(static): void $configure
     * @throws \InvalidArgumentException If the password would be refused.
     */
    protected static function buildOverTls(
        \Closure $configure,
        TlsOptions $tls,
        string $login,
        #[\SensitiveParameter]
        string $password,
        ?ConcurrencyLimiterInterface $connectionLimiter,
        int $keepAliveAfter,
        ?LoggerInterface $logger,
        ?Redactor $redactor,
    ): static {
        // The public constructor is the HTTP one: build the client around a TLS connection.
        $client = (new \ReflectionClass(static::class))->newInstanceWithoutConstructor();
        $configure($client);
        $client->connection = EppConnection::overTls(
            profile:           $client->profile(),
            tls:               $tls,
            login:             $login,
            password:          $password,
            connectionLimiter: $connectionLimiter,
            keepAliveAfter:    $keepAliveAfter,
            logger:            $logger,
            redactor:          $redactor,
        );

        return $client;
    }

    /**
     * Gives the commands sent from now on a clTRID from $generator, e.g. with a registrar prefix:
     * new UuidClTridGenerator('SHELLRENT-'). Commands whose clTRID was already read keep it.
     */
    public function useClTridGenerator(ClTridGeneratorInterface $generator): static
    {
        $this->connection->useClTridGenerator($generator);

        return $this;
    }

    /**
     * The services declared at login: over TCP/TLS only the profile services that the greeting
     * announced.
     *
     * @return array{objURIs: list<string>, extURIs: list<string>}
     */
    public function declaredServices(): array
    {
        return $this->connection->declaredServices();
    }

    /**
     * Executes a command and returns the typed response it declares. Prefer the typed methods
     * of the client: commands that the registry does not accept, or that have a
     * registry-specific replacement, are rejected before sending.
     *
     * @template TResponse of ResponseInterface
     * @param CommandInterface<TResponse> $command
     * @return TResponse
     * @throws \InvalidArgumentException If the registry does not accept the command.
     * @throws EppConnectionException    On HTTP-level errors.
     * @throws EppConcurrencyException   If no concurrency slot becomes free in time.
     * @throws EppCommandException       On EPP application errors (result code >= 2000).
     * @throws EppParseException         If the response is malformed or lacks a mandatory field.
     * @throws EppSessionException       If the session store fails.
     */
    public function execute(CommandInterface $command): ResponseInterface
    {
        return $this->connection->execute($command);
    }

    /**
     * Executes a command and returns the parsed XML, for data that no response class exposes
     * yet. The same registry checks as execute() apply.
     *
     * @param CommandInterface<ResponseInterface> $command
     * @throws \InvalidArgumentException If the registry does not accept the command.
     * @throws EppConnectionException    On HTTP-level errors.
     * @throws EppConcurrencyException   If no concurrency slot becomes free in time.
     * @throws EppCommandException       On EPP application errors (result code >= 2000).
     * @throws EppParseException         If the response XML is malformed.
     * @throws EppSessionException       If the session store fails.
     */
    public function executeRaw(CommandInterface $command): XmlParser
    {
        return $this->connection->executeRaw($command);
    }

    /**
     * Sends a <hello> outside the session and returns the server's <greeting>.
     *
     * @throws EppConnectionException  On HTTP-level errors.
     * @throws EppConcurrencyException If no concurrency slot becomes free in time.
     * @throws EppParseException       If the greeting XML is malformed.
     */
    public function hello(): GreetingResponse
    {
        return $this->connection->hello();
    }

    /**
     * Sends a <hello> on the session (logging in first if needed) to keep an idle session open.
     *
     * @throws EppConnectionException  On HTTP-level errors.
     * @throws EppConcurrencyException If no concurrency slot becomes free in time.
     * @throws EppCommandException     If a needed login fails.
     * @throws EppParseException       If a response is malformed.
     * @throws EppSessionException     If the session store fails.
     */
    public function keepAlive(): GreetingResponse
    {
        return $this->connection->keepAlive();
    }

    /**
     * Polls the message queue: op=req returns the next message (1301) or none (1300); op=ack
     * removes the message $msgID.
     *
     * @throws \InvalidArgumentException If op=ack is used without a msgID.
     * @throws EppConnectionException    On HTTP-level errors.
     * @throws EppConcurrencyException   If no concurrency slot becomes free in time.
     * @throws EppCommandException       On EPP application errors.
     * @throws EppParseException         If the response XML is malformed.
     * @throws EppSessionException       If the session store fails.
     */
    public function poll(PollOp $op = PollOp::Req, ?string $msgID = null): PollResponse
    {
        return $this->connection->execute(new Poll($op, $msgID));
    }

    /**
     * Opens a new session now and returns the login response. Commands log in by themselves:
     * call this only to check the credentials or read the login data; after an automatic login
     * use getLastLoginResponse().
     *
     * @throws EppConnectionException  On HTTP-level errors.
     * @throws EppConcurrencyException If no concurrency slot becomes free in time.
     * @throws EppCommandException     If the server rejects the login.
     * @throws EppParseException       If the response XML is malformed.
     * @throws EppSessionException     If the session store fails.
     */
    public function login(): LoginResponse
    {
        return $this->connection->login();
    }

    /**
     * Changes the registrar password with a login carrying <newPW>. The new password is used for
     * the next logins of this client; other processes sharing the session need the new
     * password in their configuration before their next login.
     *
     * @throws \InvalidArgumentException If the registry would refuse the new password.
     * @throws EppConnectionException    On HTTP-level errors.
     * @throws EppConcurrencyException   If no concurrency slot becomes free in time.
     * @throws EppCommandException       If the server rejects the login or the new password.
     * @throws EppParseException         If the response XML is malformed.
     * @throws EppSessionException       If the session store fails.
     */
    public function changePassword(#[\SensitiveParameter] string $newPassword): LoginResponse
    {
        return $this->connection->changePassword($newPassword);
    }

    /**
     * The response of the last login made by this client, automatic or explicit; null before the
     * first one.
     */
    public function getLastLoginResponse(): ?LoginResponse
    {
        return $this->connection->getLastLoginResponse();
    }

    /**
     * Closes the stored session on the server. With a shared store this ends the session of
     * every process: it is an administrative operation, not something workers should call.
     *
     * @throws EppConnectionException  On HTTP-level errors.
     * @throws EppConcurrencyException If no concurrency slot becomes free in time.
     * @throws EppSessionException     If the session store fails.
     */
    public function logout(): void
    {
        $this->connection->logout();
    }

    /**
     * Logs out and closes the TCP connection of this client (also done when the client is
     * destroyed). Over HTTP it does nothing: the shared session stays for the other processes.
     *
     * @throws EppConnectionException  On transport errors.
     * @throws EppConcurrencyException If no concurrency slot becomes free in time.
     * @throws EppSessionException     If the session store fails.
     */
    public function close(): void
    {
        $this->connection->close();
    }

    /**
     * Returns the current session state from the store.
     *
     * @throws EppSessionException If the session store fails.
     */
    public function getSessionState(): SessionState
    {
        return $this->connection->getSessionState();
    }

    /**
     * The registry behaviour used by the connection.
     */
    abstract protected function profile(): RegistryProfileInterface;
}
