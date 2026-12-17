<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain\Dto;

use Eppresso\Enum\TransferOp;
use Eppresso\Model\Period;

/**
 * DTO for the domain:transfer command (RFC 5731 §3.2.4).
 *
 * authInfo is required for op=request. authInfoRoid is the ROID of the contact/domain
 * to which the authInfo belongs (optional roid attribute on <domain:pw>).
 */
readonly class DomainTransferData
{
    public function __construct(
        public string $name,
        public TransferOp $op,
        public ?Period $period = null,
        public ?string $authInfo = null,
        public ?string $authInfoRoid = null,
    ) {
    }
}
