<?php

declare(strict_types=1);

namespace Eppresso\Model;

use Eppresso\Enum\ContactType;

/**
 * A reference to a contact object with its role on a domain.
 */
readonly class ContactReference
{
    public function __construct(
        public string $id,
        public ContactType $type,
    ) {
    }
}
