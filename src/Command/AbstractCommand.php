<?php

declare(strict_types=1);

namespace Eppresso\Command;

use Eppresso\Command\ClTrid\ClTridGeneratorInterface;
use Eppresso\Command\ClTrid\UuidClTridGenerator;
use Eppresso\Response\ResponseInterface;

/**
 * Base class for all EPP commands.
 *
 * The clTRID is a UUID v4, unless the client has a ClTridGeneratorInterface and assigns one
 * before the command is sent; once read, it does not change, so a resend keeps it.
 *
 * @template-covariant TResponse of ResponseInterface
 * @implements CommandInterface<TResponse>
 */
abstract class AbstractCommand implements CommandInterface
{
    private ?string $clTRID = null;

    public function __construct()
    {
    }

    public function getClTRID(): string
    {
        return $this->clTRID ??= (new UuidClTridGenerator())->generate();
    }

    /**
     * Gives the command a clTRID from $generator, unless it already has one (it was read or
     * assigned before). Called by the connection before sending.
     *
     * @internal
     */
    public function assignClTRID(ClTridGeneratorInterface $generator): void
    {
        $this->clTRID ??= $generator->generate();
    }

    /**
     * Not retry-safe by default: commands that change nothing override it.
     */
    public function isRetrySafe(): bool
    {
        return false;
    }
}
