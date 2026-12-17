<?php

declare(strict_types=1);

namespace Eppresso\Model\Launch;

use Eppresso\Enum\Launch\LaunchObjectType;

/**
 * The <launch:create> of a domain create (RFC 8334 §3.3): the phase, the signed marks of a
 * sunrise create, the claims notices of a claims create, and whether an application or a
 * registration is made.
 */
readonly class LaunchCreate
{
    /**
     * @param LaunchPhase           $phase              The current phase of the registry.
     * @param LaunchObjectType|null $type               Application or registration; the server
     *                                                  decides when null.
     * @param list<string>          $encodedSignedMarks Signed Mark Data files (SMD), base64-encoded,
     *                                                  as given by the trademark validator; sent as
     *                                                  they are.
     * @param list<LaunchNotice>    $notices            Accepted claims notices.
     * @throws \InvalidArgumentException If a signed mark is empty.
     */
    public function __construct(
        public LaunchPhase $phase,
        public ?LaunchObjectType $type = null,
        public array $encodedSignedMarks = [],
        public array $notices = [],
    ) {
        foreach ($encodedSignedMarks as $mark) {
            if (trim($mark) === '') {
                throw new \InvalidArgumentException('An encoded signed mark must not be empty.');
            }
        }
    }

    /**
     * Sunrise create with one or more SMD files (RFC 8334 §3.3.1).
     *
     * @param list<string> $encodedSignedMarks
     * @throws \InvalidArgumentException If no signed mark is given.
     */
    public static function sunrise(
        array $encodedSignedMarks,
        ?LaunchObjectType $type = LaunchObjectType::Application,
    ): self {
        if ($encodedSignedMarks === []) {
            throw new \InvalidArgumentException('A sunrise create needs a signed mark (SMD).');
        }

        return new self(LaunchPhase::sunrise(), $type, $encodedSignedMarks);
    }

    /**
     * Claims create with the notices accepted by the registrant (RFC 8334 §3.3.2).
     *
     * @param list<LaunchNotice> $notices
     * @throws \InvalidArgumentException If no notice is given.
     */
    public static function claims(array $notices, ?LaunchPhase $phase = null): self
    {
        if ($notices === []) {
            throw new \InvalidArgumentException('A claims create needs an accepted claims notice.');
        }

        return new self($phase ?? LaunchPhase::claims(), notices: $notices);
    }
}
