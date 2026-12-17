<?php

declare(strict_types=1);

namespace Eppresso\Command\Host\Dto;

use Eppresso\Enum\HostStatus;
use Eppresso\Model\HostAddress;

/**
 * DTO for the host:update command (RFC 5732 §3.2.3).
 *
 * At least one change must be present; validated by HostUpdate's constructor.
 *
 * Note on renaming: if renaming a subordinate host (whose name is within a domain
 * managed by the registrar), some registries require the new name to remain within
 * the same parent domain. This is not validated by the library — it is the caller's
 * responsibility to ensure the new name is valid.
 *
 * @property array<HostAddress> $addAddresses
 * @property array<HostStatus>  $addStatuses
 * @property array<HostAddress> $remAddresses
 * @property array<HostStatus>  $remStatuses
 */
readonly class HostUpdateData
{
    /**
     * @param array<HostAddress> $addAddresses
     * @param array<HostStatus>  $addStatuses
     * @param array<HostAddress> $remAddresses
     * @param array<HostStatus>  $remStatuses
     */
    public function __construct(
        public string $name,
        public array $addAddresses = [],
        public array $addStatuses = [],
        public array $remAddresses = [],
        public array $remStatuses = [],
        public ?string $newName = null,
    ) {
    }
}
