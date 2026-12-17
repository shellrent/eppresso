<?php

declare(strict_types=1);

namespace Eppresso\Model\SecDns;

/**
 * DNSSEC DS data as defined by secDNS-1.1 (RFC 5910 §4.1, DS Data Interface), optionally with
 * the key it was computed from.
 */
readonly class DsData
{
    public function __construct(
        public int $keyTag,
        public int $alg,
        public int $digestType,
        public string $digest,
        public ?KeyData $keyData = null,
    ) {
    }
}
