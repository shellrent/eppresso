<?php

declare(strict_types=1);

namespace Eppresso\Model\Launch;

/**
 * The <launch:chkData> of a claims or trademark check (RFC 8334 §3.1.1).
 */
readonly class LaunchCheckData
{
    /**
     * @param LaunchPhase|null        $phase   The phase of the check (absent in a trademark check).
     * @param list<LaunchCheckResult> $results One per name.
     */
    public function __construct(
        public ?LaunchPhase $phase,
        public array $results,
    ) {
    }

    public function resultFor(string $name): ?LaunchCheckResult
    {
        foreach ($this->results as $result) {
            if (strcasecmp($result->name, $name) === 0) {
                return $result;
            }
        }

        return null;
    }
}
