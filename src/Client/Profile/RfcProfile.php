<?php

declare(strict_types=1);

namespace Eppresso\Client\Profile;

use Eppresso\Command\CommandInterface;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Exception\EppCommandException;
use Eppresso\Response\Session\LoginResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * Generic RFC 5730-5733 registry: domain, contact and host objects, no extensions, every
 * command accepted. Registry profiles extend it.
 */
class RfcProfile implements RegistryProfileInterface
{
    /** Set by the constructor; subclasses that do not call it never use loginSec. */
    private bool $loginSec = false;

    /**
     * @param bool $loginSec Send the passwords in the Login Security Extension (RFC 8807), for
     *                       servers that announce it: needed for passwords over 16 characters.
     */
    public function __construct(bool $loginSec = false)
    {
        $this->loginSec = $loginSec;
    }

    public function name(): string
    {
        return 'rfc';
    }

    public function objectUris(): array
    {
        return [RfcNamespaces::DOMAIN, RfcNamespaces::CONTACT, RfcNamespaces::HOST];
    }

    public function extensionUris(): array
    {
        return $this->loginSec ? [RfcNamespaces::LOGIN_SEC] : [];
    }

    public function usesLoginSec(): bool
    {
        return $this->loginSec;
    }

    /**
     * RFC 5730 has no dedicated code for a command sent on a closed session.
     */
    public function isSessionNotOpen(XmlParser $parser): bool
    {
        return false;
    }

    public function commandException(XmlParser $parser): EppCommandException
    {
        return new EppCommandException(
            resultCode: $parser->getResultCode(),
            resultMsg:  $parser->getResultMsg(),
            reason:     $parser->getReason(),
            clTRID:     $parser->getClTRID(),
            svTRID:     $parser->getSvTRID(),
            results:    $parser->getResults(),
        );
    }

    public function parseLoginResponse(XmlParser $parser): LoginResponse
    {
        return LoginResponse::fromXmlParser($parser);
    }

    /**
     * RFC 5730 pwType: 6 to 16 characters, no leading, trailing or repeated whitespace. With
     * loginSec (RFC 8807 pwType) there is no maximum length.
     */
    public function assertValidNewPassword(string $currentPassword, string $newPassword): void
    {
        $this->assertNewPassword($currentPassword, $newPassword, 6, $this->usesLoginSec() ? null : 16);
    }

    public function requestExtensions(ExtensibleCommand $command): array
    {
        return [];
    }

    public function assertCommandAllowed(CommandInterface $command): void
    {
    }

    /**
     * @throws \InvalidArgumentException
     */
    protected function assertNewPassword(string $current, string $new, int $minLength, ?int $maxLength): void
    {
        $length = (int) preg_match_all('/./su', $new);
        if ($maxLength === null && $length < $minLength) {
            throw new \InvalidArgumentException(sprintf(
                'The new password must be at least %d characters long, %d given.',
                $minLength,
                $length,
            ));
        }

        if ($maxLength !== null && ($length < $minLength || $length > $maxLength)) {
            throw new \InvalidArgumentException(sprintf(
                'The new password must be %d to %d characters long, %d given.',
                $minLength,
                $maxLength,
                $length,
            ));
        }

        if (preg_match('/^\S(?:\S| (?! ))*$/u', $new) !== 1) {
            throw new \InvalidArgumentException(
                'The new password must not contain tabs, line breaks, or leading, trailing or repeated spaces.',
            );
        }

        if ($new === $current) {
            throw new \InvalidArgumentException('The new password must differ from the current one.');
        }
    }

    /**
     * Rejects $command when it is an instance of one of the keys of $rejected, with the message
     * of that key, or when it belongs to one of the namespaces of $otherRegistries.
     *
     * @param CommandInterface<\Eppresso\Response\ResponseInterface> $command
     * @param array<class-string, string>                           $rejected
     * @param list<string>                                           $otherRegistries Namespace prefixes.
     * @throws \InvalidArgumentException
     */
    protected function reject(
        CommandInterface $command,
        array $rejected,
        array $otherRegistries,
        string $registry,
    ): void {
        foreach ($otherRegistries as $prefix) {
            if (str_starts_with($command::class, $prefix)) {
                throw new \InvalidArgumentException(sprintf(
                    '%s cannot be sent to %s: it belongs to another registry.',
                    $command::class,
                    $registry,
                ));
            }
        }

        foreach ($rejected as $class => $reason) {
            if ($command instanceof $class) {
                throw new \InvalidArgumentException(sprintf('%s: %s', $registry, $reason));
            }
        }
    }
}
