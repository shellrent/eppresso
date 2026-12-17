<?php

declare(strict_types=1);

namespace Eppresso\Client\Profile;

use Eppresso\Command\CommandInterface;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\RequestExtension;
use Eppresso\Exception\EppCommandException;
use Eppresso\Response\Session\LoginResponse;
use Eppresso\Xml\XmlParser;

/**
 * What changes from one registry to another for the EppConnection: the services declared at
 * login, how the server reports a closed session, how errors map to exceptions, and which
 * commands the registry does not accept.
 */
interface RegistryProfileInterface
{
    /**
     * Short name of the registry for the log context (e.g. "registro.it").
     */
    public function name(): string;

    /**
     * Object namespace URIs declared in <login><svcs><objURI>.
     *
     * @return list<string>
     */
    public function objectUris(): array;

    /**
     * Extension namespace URIs declared in <login><svcs><svcExtension><extURI>.
     *
     * @return list<string>
     */
    public function extensionUris(): array;

    /**
     * True when the login sends the passwords in the Login Security Extension (RFC 8807); the
     * extension URI is then among extensionUris().
     */
    public function usesLoginSec(): bool;

    /**
     * True when the server rejected a command because the session is not open, so the command
     * was not executed and can be sent again after a new login.
     */
    public function isSessionNotOpen(XmlParser $parser): bool;

    /**
     * The exception for an error response (result code >= 2000).
     */
    public function commandException(XmlParser $parser): EppCommandException;

    /**
     * The typed response of a successful login. Registries return a subclass of LoginResponse
     * with their login data (e.g. the Registro.it credit).
     *
     * @throws \Eppresso\Exception\EppParseException If the response lacks a mandatory field.
     */
    public function parseLoginResponse(XmlParser $parser): LoginResponse;

    /**
     * Rejects, before sending, a new password that the registry would refuse.
     *
     * @throws \InvalidArgumentException
     */
    public function assertValidNewPassword(string $currentPassword, string $newPassword): void;

    /**
     * Extensions the registry wants on a generic command, added by the connection when the
     * command has none of the same namespace (e.g. the Verisign namestoreExt).
     *
     * @param ExtensibleCommand<\Eppresso\Response\ResponseInterface> $command
     * @return list<RequestExtension>
     * @throws \InvalidArgumentException If the command cannot get them.
     */
    public function requestExtensions(ExtensibleCommand $command): array;

    /**
     * Rejects, before sending, a command that the registry does not accept or that has a
     * registry-specific replacement.
     *
     * @param CommandInterface<\Eppresso\Response\ResponseInterface> $command
     * @throws \InvalidArgumentException
     */
    public function assertCommandAllowed(CommandInterface $command): void;
}
