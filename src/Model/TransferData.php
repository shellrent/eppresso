<?php

declare(strict_types=1);

namespace Eppresso\Model;

use Eppresso\Enum\TransferStatus;

/**
 * The <domain:trnData> or <contact:trnData> of a transfer response or of a poll message
 * (RFC 5731 §3.2.4, RFC 5733 §3.2.4). acID and acDate are mandatory in the RFCs but some
 * registries omit them in poll messages (.it.com).
 */
readonly class TransferData
{
    /**
     * @param 'domain'|'contact' $object The object type.
     * @param string             $id     The domain name or the contact ID.
     */
    public function __construct(
        public string $object,
        public string $id,
        public TransferStatus $trStatus,
        public string $reID,
        public \DateTimeImmutable $reDate,
        public ?string $acID = null,
        public ?\DateTimeImmutable $acDate = null,
        public ?\DateTimeImmutable $exDate = null,
    ) {
    }
}
