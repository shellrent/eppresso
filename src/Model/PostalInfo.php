<?php

declare(strict_types=1);

namespace Eppresso\Model;

use Eppresso\Enum\PostalInfoType;

/**
 * Postal information block as defined in RFC 5733.
 */
readonly class PostalInfo
{
    public function __construct(
        public PostalInfoType $type,
        public string $name,
        public ?string $org,
        public Address $addr,
    ) {
    }
}
