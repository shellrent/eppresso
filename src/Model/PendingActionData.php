<?php

declare(strict_types=1);

namespace Eppresso\Model;

/**
 * The <domain:panData> or <contact:panData> of a poll message (RFC 5731 §3.3, RFC 5733 §3.3): the
 * outcome of an action the server answered 1001 to.
 */
readonly class PendingActionData
{
    /**
     * @param 'domain'|'contact' $object   The object type.
     * @param string             $id       The domain name or the contact ID.
     * @param bool               $approved paResult: true when the action was approved and done.
     * @param string|null        $clTRID   The clTRID of the original command, when it had one.
     * @param string             $svTRID   The svTRID of the original response.
     * @param \DateTimeImmutable $date     When the review ended (paDate).
     */
    public function __construct(
        public string $object,
        public string $id,
        public bool $approved,
        public ?string $clTRID,
        public string $svTRID,
        public \DateTimeImmutable $date,
    ) {
    }
}
