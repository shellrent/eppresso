<?php

declare(strict_types=1);

namespace Eppresso\Model\Launch;

/**
 * A <launch:claimKey> (RFC 8334 §3.1.1): the key to fetch the claims notice from the validator.
 */
readonly class LaunchClaimKey
{
    /**
     * @param string      $key         The claim key.
     * @param string|null $validatorId The validator to ask (e.g. "tmch"); the ICANN TMCH when null.
     */
    public function __construct(
        public string $key,
        public ?string $validatorId = null,
    ) {
    }
}
