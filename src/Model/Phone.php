<?php

declare(strict_types=1);

namespace Eppresso\Model;

/**
 * Phone or fax number in EPP international format (+CC.number).
 */
readonly class Phone
{
    public function __construct(
        public string $number,
        public ?string $ext = null,
    ) {
    }

    public function __toString(): string
    {
        return $this->ext !== null
            ? $this->number . 'x' . $this->ext
            : $this->number;
    }
}
