<?php

declare(strict_types=1);

namespace Eppresso\Model;

use Eppresso\Enum\ContactStatus;

/**
 * A contact object as returned by an EPP contact:info response (RFC 5733).
 */
readonly class Contact
{
    /**
     * @param array<ContactStatus> $statuses   Current status values.
     * @param array<PostalInfo>    $postalInfo One or more postal info blocks (EPP allows up to 2).
     */
    public function __construct(
        public string $id,
        public string $roid,
        public array $statuses,
        public array $postalInfo,
        public ?Phone $voice,
        public ?Phone $fax,
        public string $email,
        public string $clID,
        public ?string $crID,
        public ?\DateTimeImmutable $crDate,
        public ?string $upID,
        public ?\DateTimeImmutable $upDate,
        public ?\DateTimeImmutable $trDate,
        public ?string $authInfo,
        public ?Disclose $disclose,
    ) {
    }
}
