<?php

declare(strict_types=1);

namespace Eppresso\Model\Eurid;

/**
 * An internationalised domain name in both forms, from the idn:mapping extension (idn-1.0)
 * of EURid check, info and transfer replies.
 */
readonly class EuridIdnName
{
    public function __construct(
        public string $ace,
        public string $unicode,
    ) {
    }
}
