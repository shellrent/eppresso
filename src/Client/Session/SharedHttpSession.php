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
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\EppConcurrencyException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppParseException;
use Eppresso\Exception\EppSessionException;
use Eppresso\Response\Session\GreetingResponse;
use Eppresso\Response\Session\LoginResponse;
use Eppresso\Session\SessionState;
use Eppresso\Session\SessionStoreInterface;
use Eppresso\Transport\HttpTransport;
use Eppresso\Xml\XmlParser;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Cookie\CookieJarInterface;

/**
 * The EPP session of Registro.it: an HTTP cookie kept in a SessionStoreInterface. With a shared
 * store (e.g. FileSessionStore) every process on the host reuses one session and at most one of
 * them logs in when it ends.
 *
 * Logins happen only inside the store lock, always without cookies (sending the cookie of an
 * open session makes Registro.it answer 2002/4014). When the server answers that the session is
 * not open, the command was not executed: the session logs in again, or reuses the session
 * opened meanwhile by another process, and sends it once more. Transport errors are not retried:
 * HTTP has no connection to rebuild, and they reach the caller classified
 * (EppOutcomeUnknownException when the command may have been executed).
 */
final class SharedHttpSession implements SessionInterface
{
    private ?ClTridGeneratorInterface $clTridGenerator = null;

    /** Result codes after which the server has closed the session (RFC 5730 §3). */
    private const array SESSION_CLOSING_CODES = [1500, 2500, 2501, 2502];

    private readonly ConnectionLog $log;
    private ?LoginResponse $lastLoginResponse = null;

    public function __construct(
        private readonly HttpTransport $transport,
        private readonly Exchanger $exchanger,
        private readonly RegistryProfileInterface $profile,
        private readonly string $login,
        #[\SensitiveParameter]
        private string $password,
        private readonly SessionStoreInterface $sessionStore,
        private readonly int $sessionTimeout,
    ) {
        $this->log = $exchanger->log();
    }

    public function send(string $requestXml, bool $retrySafe): XmlParser
    {
        $state     = $this->openSession();
        $cookieJar = $state->cookieJar();
        ['parser' => $parser, 'context' => $context] = $this->exchange($requestXml, $cookieJar);

        if ($this->profile->isSessionNotOpen($parser)) {
            $state     = $this->reopenSession($state);
            $cookieJar = $state->cookieJar();
            ['parser' => $parser, 'context' => $context] = $this->exchange($requestXml, $cookieJar);
        }

        $resultCode = $parser->getResultCode();
        if (in_array($resultCode, self::SESSION_CLOSING_CODES, true) || $this->profile->isSessionNotOpen($parser)) {
            $this->closeSession($state);
            $this->log->info('EPP session closed by the server', $context + ['session' => $state->generation]);
        } elseif ($resultCode < 2000) {
            $this->recordActivity($state, $cookieJar);
        }

        if (!$parser->isSuccess()) {
            $this->exchanger->fail($parser, $context);
        }

        return $parser;
    }

    public function hello(): GreetingResponse
    {
        $this->transport->useCookies(new CookieJar());

        return $this->exchanger->greeting((new Hello())->toXml());
    }

    /**
     * Whether a hello resets the server timer depends on the registry: it does on Registro.it
     * (verified on the test environment).
     */
    public function keepAlive(): GreetingResponse
    {
        $state     = $this->openSession();
        $cookieJar = $state->cookieJar();
        $this->transport->useCookies($cookieJar);
        $greeting = $this->exchanger->greeting((new Hello())->toXml());

        $this->recordActivity($state, $cookieJar);

        return $greeting;
    }

    /**
     * Replaces the shared session: logs out the stored one, then logs in, inside the lock, so the
     * registrar never has one more session open. The other processes get 2002/4015 on the old
     * session and reuse the new one.
     */
    public function login(): LoginResponse
    {
        $this->sessionStore->synchronized(fn (): SessionState => $this->replaceLocked('explicit'));

        return $this->lastLoginResponse ?? throw new \LogicException('A successful login stores its response.');
    }

    /**
     * The login opens a new session, which replaces the stored one. Other processes keep using
     * the shared session, but their configured password is now wrong: update the stored
     * credentials before their next login.
     */
    public function changePassword(#[\SensitiveParameter] string $newPassword): LoginResponse
    {
        $this->profile->assertValidNewPassword($this->password, $newPassword);

        $this->sessionStore->synchronized(
            fn (): SessionState => $this->replaceLocked('password change', $newPassword),
        );

        return $this->lastLoginResponse ?? throw new \LogicException('A successful login stores its response.');
    }

    /**
     * A login made by another process sharing the session store is not seen here.
     */
    public function getLastLoginResponse(): ?LoginResponse
    {
        return $this->lastLoginResponse;
    }

    /**
     * Closes the stored session; with a shared store, for every process.
     */
    public function logout(): void
    {
        $this->sessionStore->synchronized(function (): void {
            $state = $this->sessionStore->load();
            if ($state->loggedIn) {
                $this->logoutLocked($state);
            }
        });
    }

    public function rememberCredit(string $amount, string $event, bool $low): void
    {
        $this->sessionStore->synchronized(function () use ($amount): void {
            $this->sessionStore->save($this->sessionStore->load()->withCredit($amount, time()));
        });

        $context = ['credit' => $amount, 'event' => $event];
        if ($low) {
            $this->log->warning('EPP credit', $context);
        } else {
            $this->log->info('EPP credit', $context);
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
        return ['objURIs' => $this->profile->objectUris(), 'extURIs' => $this->profile->extensionUris()];
    }

    public function getSessionState(): SessionState
    {
        return $this->sessionStore->load();
    }

    /**
     * The shared session belongs to every process of the host: nothing to release here.
     */
    public function close(): void
    {
    }

    /**
     * @return array{parser: XmlParser, context: array<string, mixed>}
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     * @throws EppParseException
     */
    private function exchange(string $requestXml, CookieJarInterface $cookieJar): array
    {
        $this->transport->useCookies($cookieJar);

        return $this->exchanger->command($requestXml);
    }

    /**
     * Returns a usable session, logging in when the stored one is closed or idle for too long.
     *
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     * @throws EppCommandException
     * @throws EppParseException
     * @throws EppSessionException
     */
    private function openSession(): SessionState
    {
        $state = $this->sessionStore->load();
        if ($state->isUsable($this->sessionTimeout, time())) {
            return $state;
        }

        return $this->sessionStore->synchronized(function (): SessionState {
            // Another process may have logged in while this one waited for the lock.
            $current = $this->sessionStore->load();

            if ($current->isUsable($this->sessionTimeout, time())) {
                return $current;
            }

            return $this->loginLocked($current->loggedIn ? 'session idle' : 'no session');
        });
    }

    /**
     * Replaces a session that the server reported as not open: reuses the session opened by
     * another process meanwhile, or logs in.
     *
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     * @throws EppCommandException
     * @throws EppParseException
     * @throws EppSessionException
     */
    private function reopenSession(SessionState $failed): SessionState
    {
        return $this->sessionStore->synchronized(function () use ($failed): SessionState {
            $current = $this->sessionStore->load();

            return $current->loggedIn && $current->generation > $failed->generation
                ? $current
                : $this->loginLocked('session not open');
        });
    }

    /**
     * Logs out the stored session, if any, then logs in. Call it only inside synchronized().
     *
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     * @throws EppCommandException
     * @throws EppParseException
     * @throws EppSessionException
     */
    private function replaceLocked(string $trigger, #[\SensitiveParameter] ?string $newPassword = null): SessionState
    {
        $current = $this->sessionStore->load();
        if ($current->loggedIn) {
            $this->logoutLocked($current);
        }

        return $this->loginLocked($trigger, $newPassword);
    }

    /**
     * Sends a logout on $state and stores it as closed, whatever the answer. Call it only inside
     * synchronized().
     *
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     * @throws EppSessionException
     */
    private function logoutLocked(SessionState $state): void
    {
        try {
            try {
                $logoutXml = $this->withClTRID(new Logout())->toXml();
                ['context' => $context] = $this->exchange($logoutXml, $state->cookieJar());
            } catch (EppParseException) {
                $context = []; // already logged; the session is closed anyway
            }
            $this->log->info('EPP logout', $context + ['command' => 'logout', 'session' => $state->generation]);
        } finally {
            $this->sessionStore->save($state->closed());
        }
    }

    /**
     * Logs in with no cookies, so the server always opens a new session, and stores it. With
     * $newPassword the login also changes the password. $trigger says why, for the log. Call it
     * only inside synchronized().
     *
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     * @throws EppCommandException
     * @throws EppParseException
     * @throws EppSessionException
     */
    private function loginLocked(string $trigger, #[\SensitiveParameter] ?string $newPassword = null): SessionState
    {
        $requestXml = $this->withClTRID(new Login(new LoginData(
            clID:     $this->login,
            pw:       $this->password,
            newPw:    $newPassword,
            objURIs:  $this->profile->objectUris(),
            extURIs:  $this->profile->extensionUris(),
            loginSec: $this->profile->usesLoginSec(),
        )))->toXml();

        $cookieJar = new CookieJar();
        ['parser' => $parser, 'context' => $context] = $this->exchange($requestXml, $cookieJar);
        $context['trigger'] = $trigger;

        if (!$parser->isSuccess()) {
            $this->log->refusedLoginEvents($parser, $context);
            $this->exchanger->fail($parser, $context);
        }

        if ($newPassword !== null) {
            $this->password = $newPassword;
        }

        $this->lastLoginResponse = $this->profile->parseLoginResponse($parser);
        $previous = $this->sessionStore->load();
        $now      = time();
        $state    = SessionState::loggedIn($previous->generation + 1, $now, $cookieJar)
            ->withCreditOf($previous)
            ->withCredit($this->lastLoginResponse->credit(), $now);
        $this->sessionStore->save($state);

        $context['session'] = $state->generation;
        $this->log->info($newPassword !== null ? 'EPP password changed' : 'EPP login', $context);
        foreach ($this->lastLoginResponse->warnings() as $warning) {
            $this->log->warning($warning, $context);
        }
        foreach ($this->lastLoginResponse->errors() as $error) {
            $this->log->error($error, $context);
        }

        return $state;
    }

    /**
     * Records a successful command on $used, with the cookies of the response, unless another
     * process has replaced the session meanwhile.
     *
     * @throws EppSessionException
     */
    private function recordActivity(SessionState $used, CookieJarInterface $cookieJar): void
    {
        $now = time();
        if ($used->lastActivity === $now && $used->hasCookiesOf($cookieJar)) {
            return;
        }

        $this->sessionStore->synchronized(function () use ($used, $cookieJar, $now): void {
            $current = $this->sessionStore->load();
            if ($current->loggedIn && $current->generation === $used->generation) {
                $this->sessionStore->save($current->withActivity($now, $cookieJar));
            }
        });
    }

    /**
     * Marks $used as closed after the server ended it, unless another process has already
     * replaced it.
     *
     * @throws EppSessionException
     */
    private function closeSession(SessionState $used): void
    {
        $this->sessionStore->synchronized(function () use ($used): void {
            $current = $this->sessionStore->load();
            if ($current->loggedIn && $current->generation === $used->generation) {
                $this->sessionStore->save($current->closed());
            }
        });
    }
}
