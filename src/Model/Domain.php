<?php

declare(strict_types=1);

namespace Eppresso\Model;

use Eppresso\Enum\DomainStatus;

/**
 * A domain object as returned by an EPP domain:info response (RFC 5731).
 */
readonly class Domain
{
    /**
     * @param array<DomainStatus>     $statuses          Current status values.
     * @param array<ContactReference> $contacts          Admin/tech/billing contacts.
     * @param array<Nameserver>       $nameservers       Delegated nameservers.
     * @param array<string>           $subordinateHosts  Subordinate host objects under this domain.
     */
    public function __construct(
        public string $name,
        public string $roid,
        public array $statuses,
        public ?string $registrant,
        public array $contacts,
        public array $nameservers,
        public array $subordinateHosts,
        public string $clID,
        public ?string $crID,
        public ?\DateTimeImmutable $crDate,
        public ?string $upID,
        public ?\DateTimeImmutable $upDate,
        public ?\DateTimeImmutable $exDate,
        public ?\DateTimeImmutable $trDate,
        public ?string $authInfo,
    ) {
    }
}
