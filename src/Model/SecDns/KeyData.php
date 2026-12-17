<?php

declare(strict_types=1);

namespace Eppresso\Model\SecDns;

/**
 * DNSSEC public key as defined by secDNS-1.1 (RFC 5910 §4.2, Key Data Interface): the DNSKEY
 * fields, from which the registry computes the DS record.
 */
readonly class KeyData
{
    /**
     * @param int    $flags    DNSKEY flags: 256 for a ZSK, 257 for a KSK.
     * @param int    $protocol DNSKEY protocol, always 3.
     * @param int    $alg      DNSSEC algorithm number (RFC 4034).
     * @param string $pubKey   Public key in base64.
     */
    public function __construct(
        public int $flags,
        public int $protocol,
        public int $alg,
        public string $pubKey,
    ) {
    }
}
