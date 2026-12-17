<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Enum\It\ItDnsCheckStatus;

/**
 * The outcome of a DNS test on one name server.
 */
readonly class ItDnsTestNameserver
{
    /**
     * @param list<ItDnsDetail> $details
     */
    public function __construct(
        public string $name,
        public ItDnsCheckStatus $status,
        public array $details = [],
    ) {
    }
}
