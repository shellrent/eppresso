<?php

declare(strict_types=1);

namespace Eppresso\Model\Launch;

/**
 * The <launch:info> of a domain info (RFC 8334 §3.2): which application or launch registration
 * to return.
 */
readonly class LaunchInfo
{
    /**
     * @param LaunchPhase $phase         The phase of the application or registration.
     * @param string|null $applicationId The application; null for a launch registration.
     * @param bool        $includeMark   Return the mark of the application.
     */
    public function __construct(
        public LaunchPhase $phase,
        public ?string $applicationId = null,
        public bool $includeMark = false,
    ) {
    }
}
