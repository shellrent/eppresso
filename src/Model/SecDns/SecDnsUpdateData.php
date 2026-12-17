<?php

declare(strict_types=1);

namespace Eppresso\Model\SecDns;

/**
 * DNSSEC mutation data for <secDNS:update> (RFC 5910 §5.2.5): DS records (DS Data Interface)
 * or keys (Key Data Interface), never both.
 */
readonly class SecDnsUpdateData
{
    /**
     * @param array<DsData>  $addDsData
     * @param array<DsData>  $remDsData
     * @param bool           $removeAll  Removes every DS record or key (secDNS:rem/secDNS:all).
     * @param array<KeyData> $addKeyData
     * @param array<KeyData> $remKeyData
     * @throws \InvalidArgumentException If the update is empty, mixes the interfaces, or removes all and
     *                                   specific records together.
     */
    public function __construct(
        public array $addDsData = [],
        public array $remDsData = [],
        public bool $removeAll = false,
        public ?int $maxSigLife = null,
        public array $addKeyData = [],
        public array $remKeyData = [],
    ) {
        $hasDs  = $this->addDsData !== [] || $this->remDsData !== [];
        $hasKey = $this->addKeyData !== [] || $this->remKeyData !== [];

        if ($this->removeAll && ($this->remDsData !== [] || $this->remKeyData !== [])) {
            throw new \InvalidArgumentException('SEC DNS update cannot remove all and specific records together.');
        }

        if ($hasDs && $hasKey) {
            throw new \InvalidArgumentException(
                'SEC DNS update uses either DS records or keys: the two interfaces cannot be mixed (RFC 5910 §4).',
            );
        }

        if (!$hasDs && !$hasKey && !$this->removeAll && $this->maxSigLife === null) {
            throw new \InvalidArgumentException('SEC DNS update requires add, rem, removeAll, or maxSigLife.');
        }
    }

    public function hasKeyData(): bool
    {
        return $this->addKeyData !== [] || $this->remKeyData !== [];
    }
}
