<?php

declare(strict_types=1);

namespace Eppresso\Session;

use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Cookie\CookieJarInterface;
use GuzzleHttp\Cookie\SetCookie;

/**
 * Snapshot of an EPP session shared by the processes that use the same endpoint and login.
 *
 * The generation increases at every successful login: a process that saw a command fail on
 * generation N knows that another process has already logged in again when the stored
 * generation is greater than N. The cookies are the HTTP session cookies, in the array form
 * of Guzzle's SetCookie.
 */
final readonly class SessionState
{
    /**
     * @param array<array<string, mixed>> $cookies    SetCookie::toArray() of each session cookie.
     * @param string|null                 $credit     The last credit of the registrar reported by the
     *                                                registry (login or poll), as a decimal string.
     * @param int|null                    $creditTime When the credit was reported (Unix time).
     */
    public function __construct(
        public bool $loggedIn = false,
        public int $generation = 0,
        public ?int $lastActivity = null,
        public array $cookies = [],
        public ?string $credit = null,
        public ?int $creditTime = null,
    ) {
    }

    /**
     * The same state with a new credit; a null credit keeps the current one, which survives
     * new logins and closed sessions.
     */
    public function withCredit(?string $credit, int $time): self
    {
        if ($credit === null) {
            return $this;
        }

        return new self($this->loggedIn, $this->generation, $this->lastActivity, $this->cookies, $credit, $time);
    }

    /**
     * The same state with the credit of $other.
     */
    public function withCreditOf(self $other): self
    {
        return new self(
            $this->loggedIn,
            $this->generation,
            $this->lastActivity,
            $this->cookies,
            $other->credit,
            $other->creditTime,
        );
    }

    /**
     * A new session opened by a successful login.
     */
    public static function loggedIn(int $generation, int $now, CookieJarInterface $cookieJar): self
    {
        return new self(true, $generation, $now, self::cookiesOf($cookieJar));
    }

    /**
     * True when no command has been sent for $timeout seconds: the server has probably closed
     * the session, so a new login avoids a failing round trip.
     */
    public function isExpired(int $timeout, int $now): bool
    {
        return $this->lastActivity === null || $now - $this->lastActivity >= $timeout;
    }

    /**
     * True when the session can be used without logging in first.
     */
    public function isUsable(int $timeout, int $now): bool
    {
        return $this->loggedIn && !$this->isExpired($timeout, $now);
    }

    /**
     * The same session with a new activity time and the cookies currently in $cookieJar.
     */
    public function withActivity(int $now, CookieJarInterface $cookieJar): self
    {
        return new self(
            $this->loggedIn,
            $this->generation,
            $now,
            self::cookiesOf($cookieJar),
            $this->credit,
            $this->creditTime,
        );
    }

    /**
     * The session closed, keeping the generation so that the next login increases it.
     */
    public function closed(): self
    {
        return new self(false, $this->generation, null, [], $this->credit, $this->creditTime);
    }

    /**
     * A new cookie jar with the session cookies, to send with the next request.
     */
    public function cookieJar(): CookieJar
    {
        return new CookieJar(false, array_map(static fn (array $cookie) => new SetCookie($cookie), $this->cookies));
    }

    /**
     * True when $cookieJar holds the same cookies as this state.
     */
    public function hasCookiesOf(CookieJarInterface $cookieJar): bool
    {
        return self::cookiesOf($cookieJar) === $this->cookies;
    }

    /**
     * @return array{
     *     loggedIn: bool,
     *     generation: int,
     *     lastActivity: ?int,
     *     cookies: array<array<string, mixed>>,
     *     credit: ?string,
     *     creditTime: ?int,
     * }
     */
    public function toArray(): array
    {
        return [
            'loggedIn'     => $this->loggedIn,
            'generation'   => $this->generation,
            'lastActivity' => $this->lastActivity,
            'cookies'      => $this->cookies,
            'credit'       => $this->credit,
            'creditTime'   => $this->creditTime,
        ];
    }

    /**
     * Rebuilds a state from toArray(); returns null when the data is not a valid state.
     *
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): ?self
    {
        $loggedIn     = $data['loggedIn'] ?? null;
        $generation   = $data['generation'] ?? null;
        $lastActivity = $data['lastActivity'] ?? null;
        $cookies      = $data['cookies'] ?? null;
        $credit       = $data['credit'] ?? null;
        $creditTime   = $data['creditTime'] ?? null;

        if (
            !is_bool($loggedIn)
            || !is_int($generation)
            || ($lastActivity !== null && !is_int($lastActivity))
            || !is_array($cookies)
            || ($credit !== null && !is_string($credit))
            || ($creditTime !== null && !is_int($creditTime))
        ) {
            return null;
        }

        $validCookies = [];
        foreach ($cookies as $cookie) {
            if (!is_array($cookie) || !is_string($cookie['Name'] ?? null)) {
                return null;
            }

            $validCookies[] = array_filter($cookie, 'is_string', ARRAY_FILTER_USE_KEY);
        }

        return new self($loggedIn, $generation, $lastActivity, $validCookies, $credit, $creditTime);
    }

    /**
     * @return array<array<string, mixed>>
     */
    private static function cookiesOf(CookieJarInterface $cookieJar): array
    {
        $cookies = [];
        foreach ($cookieJar as $cookie) {
            if (!$cookie->isExpired()) {
                $cookies[] = $cookie->toArray();
            }
        }

        return $cookies;
    }
}
