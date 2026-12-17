<?php

declare(strict_types=1);

namespace Eppresso\Model\Launch;

/**
 * A <launch:cd> of a claims or trademark check (RFC 8334 §3.1.1, §3.1.3).
 */
readonly class LaunchCheckResult
{
    /**
     * @param string               $name      The domain name.
     * @param bool                 $exists    True when a matching trademark exists: the create needs
     *                                        the claims form (claims check).
     * @param list<LaunchClaimKey> $claimKeys Keys to fetch the claims notices.
     */
    public function __construct(
        public string $name,
        public bool $exists,
        public array $claimKeys = [],
    ) {
    }
}
