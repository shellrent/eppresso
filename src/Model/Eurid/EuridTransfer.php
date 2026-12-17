<?php

declare(strict_types=1);

namespace Eppresso\Model\Eurid;

use Eppresso\Enum\TransferStatus;

/**
 * An EURid transfer: domain:trnData (serverApproved or pending) and, in a query, the
 * domain-ext:trnData details.
 */
readonly class EuridTransfer
{
    public function __construct(
        public string $name,
        public TransferStatus $trStatus,
        public string $reID,
        public \DateTimeImmutable $reDate,
        public string $acID,
        public \DateTimeImmutable $acDate,
        public ?\DateTimeImmutable $exDate = null,
        public ?EuridTransferDetails $details = null,
    ) {
    }
}
