<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Enum\It\ItDnsCheckStatus;

/**
 * A detail of a DNS test, e.g. "Nameserver test skipped for error in query: …".
 *
 * @see ItDnsValidation::$queries for the query that $queryId refers to.
 */
readonly class ItDnsDetail
{
    public function __construct(
        public string $text,
        public ?string $name = null,
        public ?ItDnsCheckStatus $status = null,
        public ?int $queryId = null,
    ) {
    }
}
