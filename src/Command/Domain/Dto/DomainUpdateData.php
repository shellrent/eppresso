<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain\Dto;

use Eppresso\Enum\DomainStatus;
use Eppresso\Model\ContactReference;
use Eppresso\Model\Nameserver;

/**
 * DTO for the domain:update command (RFC 5731 §3.2.5).
 *
 * At least one of the add/rem/chg blocks must be non-empty; this is enforced
 * by DomainUpdate's constructor, not by this DTO.
 *
 * @property array<string|Nameserver>  $addNameservers
 * @property array<DomainStatus>       $addStatuses
 * @property array<ContactReference>   $addContacts
 * @property array<string|Nameserver>  $remNameservers
 * @property array<DomainStatus>       $remStatuses
 * @property array<ContactReference>   $remContacts
 */
readonly class DomainUpdateData
{
    /**
     * @param array<string|Nameserver> $addNameservers
     * @param array<DomainStatus>      $addStatuses
     * @param array<ContactReference>  $addContacts
     * @param array<string|Nameserver> $remNameservers
     * @param array<DomainStatus>      $remStatuses
     * @param array<ContactReference>  $remContacts
     */
    public function __construct(
        public string $name,
        public array $addNameservers = [],
        public array $addStatuses = [],
        public array $addContacts = [],
        public array $remNameservers = [],
        public array $remStatuses = [],
        public array $remContacts = [],
        public ?string $newRegistrant = null,
        public ?string $newAuthInfo = null,
    ) {
    }
}
