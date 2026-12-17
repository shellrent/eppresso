<?php

declare(strict_types=1);

namespace Eppresso\Model;

use Eppresso\Enum\PeriodUnit;

/**
 * Registration or renewal period.
 */
readonly class Period
{
    public function __construct(
        public int $value,
        public PeriodUnit $unit = PeriodUnit::Year,
    ) {
    }

    /**
     * Returns the numeric value as a string suitable for the XML element body.
     * The unit attribute is accessed separately via $period->unit->value.
     */
    public function toXmlValue(): string
    {
        return (string) $this->value;
    }
}
