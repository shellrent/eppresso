<?php

declare(strict_types=1);

namespace Eppresso\Command\ClTrid;

/**
 * Generates the client transaction ID (clTRID) of a command, for registries that want a prefix
 * or a format. Set it with AbstractEppClient::useClTridGenerator().
 */
interface ClTridGeneratorInterface
{
    /**
     * A new clTRID: unique, 3 to 64 characters (RFC 5730 trIDStringType), without spaces.
     */
    public function generate(): string;
}
