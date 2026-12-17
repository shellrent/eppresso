<?php

declare(strict_types=1);

namespace Eppresso\Model;

use Eppresso\Enum\HostStatus;

/**
 * A host (nameserver) object as returned by an EPP host:info response (RFC 5732).
 */
readonly class Host
{
    /**
     * @param array<HostStatus>  $statuses  Current status values.
     * @param array<HostAddress> $addresses IP addresses associated with this host.
     */
    public function __construct(
        public string $name,
        public string $roid,
        public array $statuses,
        public array $addresses,
        public string $clID,
        public ?string $crID,
        public ?\DateTimeImmutable $crDate,
        public ?string $upID,
        public ?\DateTimeImmutable $upDate,
        public ?\DateTimeImmutable $trDate,
    ) {
    }
}
