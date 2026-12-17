<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

/**
 * A DNS query made by the check. $type is the record type as sent (ANY, SOA, NS, A, MX, AAAA,
 * CNAME, PTR, TXT; the schema notes that the list is not complete).
 */
readonly class ItDnsQuery
{
    public function __construct(
        public ?int $id,
        public string $queryFor,
        public string $type,
        public string $destination,
        public string $result,
    ) {
    }
}
