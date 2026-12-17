<?php

declare(strict_types=1);

namespace Eppresso\Model;

/**
 * A nameserver (hostAttr) with optional glue records.
 */
readonly class Nameserver
{
    /**
     * @param array<HostAddress> $addresses Glue records (required for subordinate nameservers).
     */
    public function __construct(
        public string $hostName,
        public array $addresses = [],
    ) {
    }
}
