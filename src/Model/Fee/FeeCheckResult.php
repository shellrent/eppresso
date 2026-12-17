<?php

declare(strict_types=1);

namespace Eppresso\Model\Fee;

/**
 * The fee data of one object in <fee:chkData> (RFC 8748 §5.1.1).
 */
readonly class FeeCheckResult
{
    /**
     * @param string                 $objectId  The object, e.g. the domain name.
     * @param bool                   $available False when the server cannot price the object or some
     *                                          command; the reason is then here or in the command.
     * @param string|null            $class     Fee class, e.g. "standard" or "premium".
     * @param string|null            $reason    Why the object cannot be priced.
     * @param list<FeeCommandResult> $commands  One per requested command (some may be missing when
     *                                          not available).
     */
    public function __construct(
        public string $objectId,
        public bool $available,
        public ?string $class,
        public ?string $reason,
        public array $commands,
    ) {
    }
}
