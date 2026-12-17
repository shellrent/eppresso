<?php

declare(strict_types=1);

namespace Eppresso\Model\Fee;

/**
 * The <fee:chkData> of a check response (RFC 8748 §5.1.1).
 */
readonly class FeeCheckData
{
    /**
     * @param string               $currency The currency of every amount.
     * @param list<FeeCheckResult> $results  One per checked object.
     */
    public function __construct(
        public string $currency,
        public array $results,
    ) {
    }

    /**
     * The result of $objectId, or null when the response has none.
     */
    public function resultFor(string $objectId): ?FeeCheckResult
    {
        foreach ($this->results as $result) {
            if (strcasecmp($result->objectId, $objectId) === 0) {
                return $result;
            }
        }

        return null;
    }
}
