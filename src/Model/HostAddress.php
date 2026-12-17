<?php

declare(strict_types=1);

namespace Eppresso\Model;

use Eppresso\Enum\HostAddressType;

/**
 * IP address (glue record) associated with a nameserver.
 */
readonly class HostAddress
{
    public function __construct(
        public string $address,
        public HostAddressType $type = HostAddressType::V4,
    ) {
    }
}
