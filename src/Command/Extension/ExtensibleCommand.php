<?php

declare(strict_types=1);

namespace Eppresso\Command\Extension;

use Eppresso\Command\CommandInterface;
use Eppresso\Response\ResponseInterface;

/**
 * A generic command (RFC 5731-5733) that accepts extensions: fee, launch, secDNS, RGP, Verisign
 * namestoreExt and idnLang, or any RequestExtension.
 *
 * @template-covariant TResponse of ResponseInterface
 * @extends CommandInterface<TResponse>
 */
interface ExtensibleCommand extends CommandInterface
{
    /**
     * A copy of the command with $extensions added after the ones it has; same clTRID.
     */
    public function withExtension(RequestExtension ...$extensions): static;

    /**
     * @return list<RequestExtension>
     */
    public function extensions(): array;

    /**
     * True when the command has an extension in $namespace.
     */
    public function hasExtension(string $namespace): bool;
}
