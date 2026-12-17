<?php

declare(strict_types=1);

namespace Eppresso\Command\Host\Dto;

use Eppresso\Model\HostAddress;

/**
 * DTO for the host:create command (RFC 5732 §3.2.1).
 *
 * For external (non-subordinate) hosts, addresses should be omitted.
 * For subordinate hosts (whose name is within a domain managed by the registrar),
 * at least one IP address is typically required by the registry.
 */
readonly class HostCreateData
{
    /**
     * @param array<HostAddress> $addresses IP addresses (glue records). Empty for external hosts.
     */
    public function __construct(
        public string $name,
        public array $addresses = [],
    ) {
    }
}
