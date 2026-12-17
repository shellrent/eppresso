<?php

declare(strict_types=1);

namespace Eppresso\Model\SecDns;

/**
 * DNSSEC data for create/info extension payloads (RFC 5910): DS records (DS Data Interface) or
 * keys (Key Data Interface), never both, as a server supports only one interface.
 */
readonly class SecDnsData
{
    /**
     * @param array<DsData>  $dsData  DS records (DS Data Interface).
     * @param array<KeyData> $keyData Keys (Key Data Interface).
     * @throws \InvalidArgumentException If neither or both interfaces are used.
     */
    public function __construct(
        public array $dsData = [],
        public ?int $maxSigLife = null,
        public array $keyData = [],
    ) {
        if ($this->dsData === [] && $this->keyData === []) {
            throw new \InvalidArgumentException('SEC DNS data requires at least one DS record or key.');
        }

        if ($this->dsData !== [] && $this->keyData !== []) {
            throw new \InvalidArgumentException(
                'SEC DNS data uses either DS records or keys: the two interfaces cannot be mixed (RFC 5910 §4).',
            );
        }
    }
}
