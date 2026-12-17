<?php

declare(strict_types=1);

namespace Eppresso\Client\Session;

use Eppresso\Client\ConnectionLog;
use Eppresso\Client\Exchanger;
use Eppresso\Client\Profile\RegistryProfileInterface;
use Eppresso\Command\AbstractCommand;
use Eppresso\Command\ClTrid\ClTridGeneratorInterface;
use Eppresso\Command\Session\Dto\LoginData;
use Eppresso\Command\Session\Hello;
use Eppresso\Command\Session\Login;
use Eppresso\Command\Session\Logout;
use Eppresso\Concurrency\ConcurrencyLease;
use Eppresso\Concurrency\ConcurrencyLimiterInterface;
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\EppConcurrencyException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppOutcomeUnknownException;
use Eppresso\Exception\EppParseException;
use Eppresso\Response\Session\GreetingResponse;
use Eppresso\Response\Session\LoginResponse;
use Eppresso\Session\SessionState;
use Eppresso\Transport\TransportInterface;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * The EPP session of the TCP registries (EURid, .it.com, gTLDs): the session is the connection,
 * and the connection belongs to this process (ADR 0001).
 *
 * - The first command connects, reads the greeting and logs in, declaring only the services of
 *   the profile that the greeting announces (RFC 5730 §2.9.1.1); the connection then serves every
 *   command until close(), the destruction of the session or the end of the process, which log
 *   out. Under PHP-FPM that is one connection per request; in a long-lived worker the same
 *   connection serves every job.
 * - A command sent after more than $keepAliveAfter seconds of inactivity is preceded by a
 *   <hello>, so that a connection silently dropped by a firewall is noticed before the command
 *   (EURid: 5 minutes of effective idle time). Long-lived workers can also call keepAlive().
 * - With a limiter, the connection holds a slot from connect to close, so the processes of the
 *   host never open more connections than the slots.
 * - A failure before the command is written reconnects, logs in and sends it again. After the
 *   command may have reached the server, only retry-safe commands are sent again; the others
 *   throw EppOutcomeUnknownException with their clTRID.
 */
final class ConnectionSession implements SessionInterface
{
    private ?ClTridGeneratorInterface $clTridGenerator = null;

    /** Result codes after which the server closes the connection (RFC 5730 §3). */
    private const array SESSION_CLOSING_CODES = [1500, 2500, 2501, 2502];

    private readonly ConnectionLog $log;
    private ?ConcurrencyLease $lease = null;
    private bool $loggedIn = false;
    private int $generation = 0;
    private ?int $lastActivity = null;
    private ?LoginResponse $lastLoginResponse = null;
    private ?string $credit = null;
    private ?int $creditTime = null;

    /** @var array{objURIs: list<string>, extURIs: list<string>}|null Services announced by the last greeting. */
    private ?array $services = null;

    /**
     * @param int $keepAliveAfter Seconds of inactivity after which a <hello> precedes the next command.
     */
    public function __construct(
        private readonly TransportInterface $transport,
        private readonly Exchanger $exchanger,
        private readonly RegistryProfileInterface $profile,
        private readonly string $login,
        #[\SensitiveParameter]
        private string $password,
        private readonly ?ConcurrencyLimiterInterface $limiter = null,
        private readonly int $keepAliveAfter = 240,
    ) {
        $this->log = $exchanger->log();
    }

    public function __destruct()
    {
        try {
            $this->close();
        } catch (\Throwable) {
            // Best effort at the end of the process: the server closes the session anyway.
        }
    }

    public function send(string $requestXml, bool $retrySafe): XmlParser
    {
        $this->ensureSession();

        try {
            ['parser' => $parser, 'context' => $context] = $this->exchanger->command($requestXml);
        } catch (EppOutcomeUnknownException $e) {
            $this->drop();
            if (!$retrySafe) {
                throw $e;
            }
            $this->ensureSession('connection lost');
            ['parser' => $parser, 'context' => $context] = $this->exchanger->command($requestXml);
        } catch (EppConnectionException $e) {
            // Not sent: the connection was gone before the command left.
            $this->drop();
            $this->ensureSession('connection lost');
            ['parser' => $parser, 'context' => $context] = $this->exchanger->command($requestXml);
        }

        if ($this->profile->isSessionNotOpen($parser)) {
            // The server did not execute the command: log in again and send it once more.
            $this->drop();
            $this->ensureSession('session not open');
            ['parser' => $parser, 'context' => $context] = $this->exchanger->command($requestXml);
        }

        $this->lastActivity = time();
        if (in_array($parser->getResultCode(), self::SESSION_CLOSING_CODES, true)) {
            $this->log->info('EPP session closed by the server', $context + ['session' => $this->generation]);
            $this->drop();
        }

        if (!$parser->isSuccess()) {
            $this->exchanger->fail($parser, $context);
        }

        return $parser;
    }

    /**
     * The greeting of a new connection, or of a <hello> on the open one. Does not log in.
     */
    public function hello(): GreetingResponse
    {
        if (!$this->transport->isConnected()) {
            // The session ended with its connection: the next command logs in on the new one.
            $this->drop();
            $greeting       = $this->greeting($this->connect());
            $this->services = $this->announcedServices($greeting);

            return $greeting;
        }

        return $this->exchanger->greeting((new Hello())->toXml());
    }

    public function keepAlive(): GreetingResponse
    {
        $this->ensureSession();
        $greeting           = $this->exchanger->greeting((new Hello())->toXml());
        $this->lastActivity = time();

        return $greeting;
    }

    /**
     * Logs out of the open session, if any, and logs in on a new connection.
     */
    public function login(): LoginResponse
    {
        $this->close();
        $this->openSession('explicit');

        return $this->lastLoginResponse ?? throw new \LogicException('A successful login stores its response.');
    }

    /**
     * Logs in with <newPW> on a new connection; the new password is used from then on.
     */
    public function changePassword(#[\SensitiveParameter] string $newPassword): LoginResponse
    {
        $this->profile->assertValidNewPassword($this->password, $newPassword);

        $this->close();
        $this->openSession('password change', $newPassword);

        return $this->lastLoginResponse ?? throw new \LogicException('A successful login stores its response.');
    }

    public function getLastLoginResponse(): ?LoginResponse
    {
        return $this->lastLoginResponse;
    }

    /**
     * Logs out and closes the connection (the server closes it after the logout anyway).
     */
    public function logout(): void
    {
        $this->close();
    }

    /**
     * Logs out, if logged in, closes the connection and releases its slot.
     */
    public function close(): void
    {
        if (!$this->loggedIn || !$this->transport->isConnected()) {
            $this->drop();

            return;
        }

        try {
            try {
                ['context' => $context] = $this->exchanger->command($this->withClTRID(new Logout())->toXml());
            } catch (EppParseException) {
                $context = []; // already logged; the connection is closed anyway
            }
            $this->log->info('EPP logout', $context + ['command' => 'logout', 'session' => $this->generation]);
        } finally {
            $this->drop();
        }
    }

    public function useClTridGenerator(?ClTridGeneratorInterface $generator): void
    {
        $this->clTridGenerator = $generator;
    }

    /**
     * @template T of AbstractCommand<\Eppresso\Response\ResponseInterface>
     * @param T $command
     * @return T
     */
    private function withClTRID(AbstractCommand $command): AbstractCommand
    {
        if ($this->clTridGenerator !== null) {
            $command->assignClTRID($this->clTridGenerator);
        }

        return $command;
    }

    public function declaredServices(): array
    {
        return [
            'objURIs' => $this->services['objURIs'] ?? $this->profile->objectUris(),
            'extURIs' => $this->services['extURIs'] ?? $this->profile->extensionUris(),
        ];
    }

    public function getSessionState(): SessionState
    {
        return new SessionState(
            loggedIn:     $this->loggedIn && $this->transport->isConnected(),
            generation:   $this->generation,
            lastActivity: $this->lastActivity,
            credit:       $this->credit,
            creditTime:   $this->creditTime,
        );
    }

    /**
     * The credit lives in this process only, like the connection.
     */
    public function rememberCredit(string $amount, string $event, bool $low): void
    {
        $this->credit     = $amount;
        $this->creditTime = time();

        $context = ['credit' => $amount, 'event' => $event];
        if ($low) {
            $this->log->warning('EPP credit', $context);
        } else {
            $this->log->info('EPP credit', $context);
        }
    }

    /**
     * Makes sure that the connection is open and logged in, and that an idle one still works.
     *
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     * @throws EppCommandException
     * @throws EppParseException
     */
    private function ensureSession(string $trigger = 'no session'): void
    {
        if ($this->loggedIn && !$this->transport->isConnected()) {
            $this->drop();
            $trigger = 'connection lost';
        }

        if ($this->loggedIn && $this->lastActivity !== null && time() - $this->lastActivity > $this->keepAliveAfter) {
            try {
                $this->exchanger->greeting((new Hello())->toXml());
                $this->lastActivity = time();
            } catch (EppConnectionException) {
                // <hello> is retry-safe: whatever happened, open a new session.
                $this->drop();
                $trigger = 'connection lost';
            }
        }

        if (!$this->loggedIn) {
            $this->openSession($trigger);
        }
    }

    /**
     * Connects if needed and logs in.
     *
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     * @throws EppCommandException
     * @throws EppParseException
     */
    private function openSession(string $trigger, #[\SensitiveParameter] ?string $newPassword = null): void
    {
        if (!$this->transport->isConnected()) {
            $this->services = $this->announcedServices($this->greeting($this->connect()));
        }

        $extURIs    = $this->services['extURIs'] ?? $this->profile->extensionUris();
        $requestXml = $this->withClTRID(new Login(new LoginData(
            clID:     $this->login,
            pw:       $this->password,
            newPw:    $newPassword,
            objURIs:  $this->services['objURIs'] ?? $this->profile->objectUris(),
            extURIs:  $extURIs,
            // Without the extension in the greeting, the password goes in <pw> as usual.
            loginSec: $this->profile->usesLoginSec() && in_array(RfcNamespaces::LOGIN_SEC, $extURIs, true),
        )))->toXml();

        try {
            ['parser' => $parser, 'context' => $context] = $this->exchanger->command($requestXml);
        } catch (EppConnectionException | EppParseException $e) {
            $this->drop();
            throw $e;
        }
        $context['trigger'] = $trigger;

        if (!$parser->isSuccess()) {
            // EURid answers 2501 and closes the connection; do not reuse it in any case.
            $this->drop();
            $this->log->refusedLoginEvents($parser, $context);
            $this->exchanger->fail($parser, $context);
        }

        if ($newPassword !== null) {
            $this->password = $newPassword;
        }

        $this->loggedIn          = true;
        $this->lastActivity      = time();
        $this->lastLoginResponse = $this->profile->parseLoginResponse($parser);
        $this->generation++;
        if ($this->lastLoginResponse->credit() !== null) {
            $this->credit     = $this->lastLoginResponse->credit();
            $this->creditTime = $this->lastActivity;
        }

        $context['session'] = $this->generation;
        $this->log->info($newPassword !== null ? 'EPP password changed' : 'EPP login', $context);
        foreach ($this->lastLoginResponse->warnings() as $warning) {
            $this->log->warning($warning, $context);
        }
        foreach ($this->lastLoginResponse->errors() as $error) {
            $this->log->error($error, $context);
        }
    }

    /**
     * Takes a slot, if there is a limiter, and opens the connection.
     *
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     */
    private function connect(): string
    {
        if ($this->limiter !== null && ($this->lease === null || !$this->lease->isHeld())) {
            try {
                $this->lease = $this->limiter->acquire();
            } catch (EppConcurrencyException $e) {
                $this->log->error('EPP connection not opened: ' . $e->getMessage(), ['command' => 'connect']);
                throw $e;
            }
        }

        try {
            $greeting = $this->transport->connect();
        } catch (EppConnectionException $e) {
            $this->drop();
            $this->log->error($e->getMessage(), ['command' => 'connect']);
            throw $e;
        }

        if ($greeting === null) {
            throw new EppConnectionException('The transport has no greeting: use it with a shared HTTP session.');
        }

        return $greeting;
    }

    /**
     * @throws EppParseException
     */
    private function greeting(string $xml): GreetingResponse
    {
        try {
            return GreetingResponse::fromXml($xml);
        } catch (EppParseException $e) {
            $this->drop();
            $this->log->error($e->getMessage(), ['command' => 'connect']);
            throw $e;
        }
    }

    /**
     * The services of the profile that the greeting announces: a login may only declare those
     * (RFC 5730 §2.9.1.1; EURid answers 2103 or 2307 otherwise). The others are left out with a
     * warning: the commands that need them fail with 2002 (e.g. an outdated extension version).
     *
     * @return array{objURIs: list<string>, extURIs: list<string>}
     */
    private function announcedServices(GreetingResponse $greeting): array
    {
        $objURIs = $this->profile->objectUris();
        $extURIs = $this->profile->extensionUris();
        $missing = [...array_diff($objURIs, $greeting->objURIs), ...array_diff($extURIs, $greeting->extURIs)];

        if ($missing !== []) {
            $this->log->warning('The EPP server does not announce services of the profile: not declared at login', [
                'command'  => 'login',
                'services' => array_values($missing),
                'server'   => $greeting->svID,
            ]);
        }

        return [
            'objURIs' => array_values(array_intersect($objURIs, $greeting->objURIs)),
            'extURIs' => array_values(array_intersect($extURIs, $greeting->extURIs)),
        ];
    }

    /**
     * Forgets the session: closes the connection and releases the slot.
     */
    private function drop(): void
    {
        $this->loggedIn = false;
        $this->transport->close();
        $this->lease?->release();
        $this->lease = null;
    }
}
