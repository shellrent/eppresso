<?php

declare(strict_types=1);

namespace Eppresso\Model\Eurid;

/**
 * The transfer authorisation code of an EURid domain, shown by domain:info when one exists
 * (domain:authInfo/domain:pw) with its validity (authInfo:validUntil, authInfo-1.1). A code is
 * valid for 40 days and for one combination of domain and registrant (§6.7.4).
 */
readonly class EuridTransferCode
{
    public function __construct(
        public string $code,
        public ?\DateTimeImmutable $validUntil = null,
    ) {
    }
}
