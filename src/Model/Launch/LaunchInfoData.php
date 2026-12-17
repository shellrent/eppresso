<?php

declare(strict_types=1);

namespace Eppresso\Model\Launch;

use Eppresso\Enum\Launch\LaunchStatus;

/**
 * The <launch:infData> of a domain info (RFC 8334 §3.2).
 */
readonly class LaunchInfoData
{
    /**
     * @param LaunchPhase       $phase         The phase.
     * @param string|null       $applicationId The application.
     * @param LaunchStatus|null $status        The status of the application.
     * @param string|null       $statusName    The name of a custom status.
     * @param string|null       $statusMessage Free text of the status.
     * @param list<string>      $marks         The <mark:mark> elements (RFC 7848) as XML, with includeMark.
     */
    public function __construct(
        public LaunchPhase $phase,
        public ?string $applicationId = null,
        public ?LaunchStatus $status = null,
        public ?string $statusName = null,
        public ?string $statusMessage = null,
        public array $marks = [],
    ) {
    }
}
