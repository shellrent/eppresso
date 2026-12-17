<?php

declare(strict_types=1);

namespace Eppresso\Model\Launch;

/**
 * A <launch:notice> of a claims create (RFC 8334 §3.3.2): the trademark claims notice that the
 * registrant accepted.
 */
readonly class LaunchNotice
{
    /**
     * @param string             $noticeId     Identifier of the claims notice.
     * @param \DateTimeImmutable $notAfter     End of validity of the notice.
     * @param \DateTimeImmutable $acceptedDate When the registrant accepted it.
     * @param string|null        $validatorId  Trademark validator (e.g. "tmch"); the ICANN TMCH when null.
     * @throws \InvalidArgumentException If the identifier or the validator is blank.
     */
    public function __construct(
        public string $noticeId,
        public \DateTimeImmutable $notAfter,
        public \DateTimeImmutable $acceptedDate,
        public ?string $validatorId = null,
    ) {
        if (trim($noticeId) === '' || ($validatorId !== null && trim($validatorId) === '')) {
            throw new \InvalidArgumentException('The claims notice ID and validator must not be blank.');
        }
    }
}
