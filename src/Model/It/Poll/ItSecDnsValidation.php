<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Enum\It\ItDnsCheckStatus;
use Eppresso\Model\SecDns\DsData;

/**
 * The DNSSEC part of a Registro.it DNS check (extsecDNS:secDnsErrorMsgData, Technical
 * Guidelines v4.0, §5.10): the DS records checked and the DNSSEC tests.
 */
readonly class ItSecDnsValidation
{
    /**
     * @param list<DsData>     $dsData
     * @param list<ItDnsTest>  $tests
     * @param list<ItDnsQuery> $queries
     */
    public function __construct(
        public array $dsData = [],
        public array $tests = [],
        public array $queries = [],
    ) {
    }

    /**
     * @return list<ItDnsTest>
     */
    public function testsWithStatus(ItDnsCheckStatus $status): array
    {
        return array_values(array_filter($this->tests, static fn (ItDnsTest $t): bool => $t->status === $status));
    }
}
