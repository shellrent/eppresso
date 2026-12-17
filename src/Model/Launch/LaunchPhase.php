<?php

declare(strict_types=1);

namespace Eppresso\Model\Launch;

use Eppresso\Enum\Launch\LaunchPhaseName;

/**
 * A <launch:phase> (RFC 8334 §2.3): the phase, and the name of a custom phase or of a sub-phase.
 */
readonly class LaunchPhase
{
    /**
     * @param LaunchPhaseName $phase The phase.
     * @param string|null     $name  Name of a custom phase (required with Custom) or of a sub-phase.
     * @throws \InvalidArgumentException If a custom phase has no name, or the name is blank.
     */
    public function __construct(
        public LaunchPhaseName $phase,
        public ?string $name = null,
    ) {
        if ($phase === LaunchPhaseName::Custom && $name === null) {
            throw new \InvalidArgumentException('A custom launch phase needs a name (RFC 8334 §2.3).');
        }

        if ($name !== null && trim($name) === '') {
            throw new \InvalidArgumentException('The launch phase name must not be blank.');
        }
    }

    public static function sunrise(): self
    {
        return new self(LaunchPhaseName::Sunrise);
    }

    public static function landrush(): self
    {
        return new self(LaunchPhaseName::Landrush);
    }

    public static function claims(): self
    {
        return new self(LaunchPhaseName::Claims);
    }

    public static function open(): self
    {
        return new self(LaunchPhaseName::Open);
    }

    /**
     * @throws \InvalidArgumentException If the name is blank.
     */
    public static function custom(string $name): self
    {
        return new self(LaunchPhaseName::Custom, $name);
    }
}
