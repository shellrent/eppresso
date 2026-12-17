<?php

declare(strict_types=1);

namespace Eppresso\Model\Launch;

/**
 * An application in a phase (RFC 8334 §3.4, §3.5): the <launch:update> or <launch:delete> of a
 * domain update or delete, and the <launch:creData> of a create response.
 */
readonly class LaunchApplication
{
    /**
     * @throws \InvalidArgumentException If the application ID is blank.
     */
    public function __construct(
        public LaunchPhase $phase,
        public string $applicationId,
    ) {
        if (trim($applicationId) === '') {
            throw new \InvalidArgumentException('The launch application ID must not be blank.');
        }
    }
}
