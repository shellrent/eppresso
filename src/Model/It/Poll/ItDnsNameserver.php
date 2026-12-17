<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Model\HostAddress;

/**
 * A name server of the configuration checked, with the addresses the Registry used.
 */
readonly class ItDnsNameserver
{
    /**
     * @param list<HostAddress> $addresses
     */
    public function __construct(
        public string $name,
        public array $addresses = [],
    ) {
    }
}
