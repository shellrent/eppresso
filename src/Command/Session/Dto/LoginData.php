<?php

declare(strict_types=1);

namespace Eppresso\Command\Session\Dto;

use Eppresso\Model\LoginSec\LoginSecUserAgent;
use Eppresso\Xml\Namespace\RfcNamespaces;

/**
 * Data Transfer Object for the EPP <login> command (RFC 5730 §2.9.1.1), with the optional Login
 * Security Extension (RFC 8807).
 *
 * With $loginSec the password and the new password travel in <loginSec:pw> and
 * <loginSec:newPW>, and <pw> and <newPW> carry the literal "[LOGIN-SECURITY]": passwords longer
 * than the 16 characters of RFC 5730, such as the .it.com API keys, are sent this way.
 *
 * @see \Eppresso\Command\Session\Login
 */
readonly class LoginData
{
    /** The value of <pw> and <newPW> when the password is in the loginSec extension (RFC 8807 §3.2). */
    public const string LOGIN_SECURITY = '[LOGIN-SECURITY]';

    /** Minimum length of <loginSec:pw> and <loginSec:newPW> (RFC 8807 pwType). */
    public const int LOGIN_SEC_MIN_LENGTH = 6;

    /**
     * @param string                 $clID      Registrar login identifier.
     * @param string                 $pw        Current password.
     * @param string|null            $newPw     New password to set (optional).
     * @param string                 $version   EPP version string (default '1.0').
     * @param string                 $lang      Preferred language tag (default 'en').
     * @param string[]               $objURIs   Object namespace URIs to declare.
     * @param string[]               $extURIs   Extension namespace URIs to declare; with loginSec they must
     *                                          include RfcNamespaces::LOGIN_SEC.
     * @param bool                   $loginSec  Send the passwords in the loginSec extension (RFC 8807).
     * @param LoginSecUserAgent|null $userAgent The client software, sent in the loginSec extension.
     * @throws \InvalidArgumentException If loginSec is used without its extURI, or a password would be
     *                                   refused (2004): shorter than 6 characters, "[LOGIN-SECURITY]", or
     *                                   changed by the token normalization of the schema.
     */
    public function __construct(
        public string $clID,
        #[\SensitiveParameter]
        public string $pw,
        #[\SensitiveParameter]
        public ?string $newPw = null,
        public string $version = '1.0',
        public string $lang = 'en',
        public array $objURIs = [
            RfcNamespaces::DOMAIN,
            RfcNamespaces::CONTACT,
            RfcNamespaces::HOST,
        ],
        public array $extURIs = [],
        public bool $loginSec = false,
        public ?LoginSecUserAgent $userAgent = null,
    ) {
        if (($loginSec || $userAgent !== null) && !in_array(RfcNamespaces::LOGIN_SEC, $extURIs, true)) {
            throw new \InvalidArgumentException(
                'The loginSec extension needs ' . RfcNamespaces::LOGIN_SEC . ' among the extURIs (RFC 8807 §3).',
            );
        }

        self::assertValidPassword('password', $pw, $loginSec);
        if ($newPw !== null) {
            self::assertValidPassword('new password', $newPw, $loginSec);
        }
    }

    /**
     * True when the login carries a loginSec extension: passwords or a user agent.
     */
    public function hasLoginSecExtension(): bool
    {
        return $this->loginSec || $this->userAgent !== null;
    }

    /**
     * Rejects a password that the server would refuse with 2004: "[LOGIN-SECURITY]" and, with
     * loginSec, one shorter than 6 characters or changed by the token normalization of the
     * schema. The clients call it at construction, before any login.
     *
     * @param string $field "password" or "new password", for the message.
     * @throws \InvalidArgumentException
     */
    public static function assertValidPassword(
        string $field,
        #[\SensitiveParameter]
        string $value,
        bool $loginSec,
    ): void {
        if ($value === self::LOGIN_SECURITY) {
            throw new \InvalidArgumentException(sprintf(
                'The %s must not be the literal %s (2004).',
                $field,
                self::LOGIN_SECURITY,
            ));
        }

        if (!$loginSec) {
            return;
        }

        $length = (int) preg_match_all('/./su', $value);
        if ($length < self::LOGIN_SEC_MIN_LENGTH) {
            throw new \InvalidArgumentException(sprintf(
                'The loginSec %s must be at least %d characters long, %d given (2004).',
                $field,
                self::LOGIN_SEC_MIN_LENGTH,
                $length,
            ));
        }

        // xs:token: the server would collapse whitespace and log in with another password.
        if (preg_match('/^\S(?:\S| (?! ))*$/u', $value) !== 1) {
            throw new \InvalidArgumentException(sprintf(
                'The loginSec %s must not contain tabs, line breaks, or leading, trailing or repeated spaces.',
                $field,
            ));
        }
    }
}
