<?php

declare(strict_types=1);

namespace Eppresso\Model\LoginSec;

use Eppresso\Enum\LoginSecEventLevel;
use Eppresso\Enum\LoginSecEventType;

/**
 * A loginSec:event of a login response (RFC 8807 §3.1, §4.2): a security warning or error that
 * did not prevent the login, such as a password or API key about to expire.
 *
 * The raw type and level are kept; type() and level() return the enums, or null for values
 * outside RFC 8807.
 */
readonly class LoginSecEvent
{
    /**
     * @param string                  $type     Event type (password, certificate, cipher, tlsProtocol, newPW,
     *                                          stat, custom).
     * @param string                  $level    Event level (warning, error).
     * @param string|null             $name     Name of a stat or custom event.
     * @param \DateTimeImmutable|null $exDate   When the password or certificate expires or expired.
     * @param string|null             $value    Value that caused the event, e.g. the weak cipher.
     * @param string|null             $duration Duration of a statistic, as an XML Schema duration (e.g. "P1D").
     * @param string                  $lang     Language of the message.
     * @param string|null             $message  Human-readable description, null when empty.
     */
    public function __construct(
        public string $type,
        public string $level,
        public ?string $name = null,
        public ?\DateTimeImmutable $exDate = null,
        public ?string $value = null,
        public ?string $duration = null,
        public string $lang = 'en',
        public ?string $message = null,
    ) {
    }

    public function type(): ?LoginSecEventType
    {
        return LoginSecEventType::tryFrom($this->type);
    }

    public function level(): ?LoginSecEventLevel
    {
        return LoginSecEventLevel::tryFrom($this->level);
    }

    public function isError(): bool
    {
        return $this->level() === LoginSecEventLevel::Error;
    }

    /**
     * One line for the log, e.g. 'loginSec password warning (expires 2026-11-29T10:00:00+00:00):
     * Password expiration soon'. It never contains credentials: the server does not send them.
     */
    public function describe(): string
    {
        $details = array_filter([
            $this->name,
            $this->exDate !== null ? 'expires ' . $this->exDate->format(\DateTimeInterface::ATOM) : null,
            $this->value !== null ? 'value ' . $this->value : null,
            $this->duration !== null ? 'duration ' . $this->duration : null,
        ]);

        return sprintf(
            'loginSec %s %s%s%s',
            $this->type,
            $this->level,
            $details !== [] ? ' (' . implode(', ', $details) . ')' : '',
            $this->message !== null ? ': ' . $this->message : '',
        );
    }
}
