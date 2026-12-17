<?php

declare(strict_types=1);

namespace Eppresso\Model\Launch;

use Eppresso\Enum\Launch\LaunchCheckType;

/**
 * The <launch:check> of a domain check (RFC 8334 §3.1).
 */
readonly class LaunchCheck
{
    /**
     * @param LaunchCheckType  $type  The form: claims, availability in a phase, or trademark.
     * @param LaunchPhase|null $phase The phase; required by the availability form.
     * @throws \InvalidArgumentException If an availability check has no phase.
     */
    public function __construct(
        public LaunchCheckType $type,
        public ?LaunchPhase $phase = null,
    ) {
        if ($type === LaunchCheckType::Avail && $phase === null) {
            throw new \InvalidArgumentException('A launch availability check needs a phase (RFC 8334 §3.1.2).');
        }
    }

    /**
     * Claims check: whether each name needs a claims notice.
     */
    public static function claims(?LaunchPhase $phase = null): self
    {
        return new self(LaunchCheckType::Claims, $phase ?? LaunchPhase::claims());
    }

    /**
     * Availability check of each name in $phase.
     */
    public static function availability(LaunchPhase $phase): self
    {
        return new self(LaunchCheckType::Avail, $phase);
    }
}
