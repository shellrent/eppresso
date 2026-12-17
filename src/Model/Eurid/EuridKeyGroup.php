<?php

declare(strict_types=1);

namespace Eppresso\Model\Eurid;

use Eppresso\Model\SecDns\KeyData;

/**
 * A key group (keygroup-1.1, Registration Guidelines Part 2, June 2026, chapter 8): a named set
 * of up to 4 DNSSEC keys that domains link to instead of their own keys.
 */
readonly class EuridKeyGroup
{
    /**
     * @param list<KeyData> $keyData
     */
    public function __construct(
        public string $name,
        public array $keyData = [],
    ) {
    }
}
