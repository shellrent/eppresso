<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Enum\It\ItDnsCheckStatus;

/**
 * One test of a DNS check (e.g. NameserversAnswerTest, NSCompareTest, DSRecordValidationTest).
 */
readonly class ItDnsTest
{
    /**
     * @param ItDnsCheckStatus|null     $status      Null for a skipped test.
     * @param list<ItDnsTestNameserver> $nameservers The outcome on each name server.
     * @param list<ItDnsDetail>         $details     Details not tied to a name server.
     */
    public function __construct(
        public string $name,
        public ?ItDnsCheckStatus $status,
        public bool $skipped = false,
        public array $nameservers = [],
        public array $details = [],
    ) {
    }
}
