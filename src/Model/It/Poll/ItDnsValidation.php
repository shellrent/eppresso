<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Enum\It\ItDnsCheckStatus;

/**
 * The result of a Registro.it DNS check (extdom:DnsValidatorResult, Technical Guidelines v4.0,
 * §4.3.2 example 3): the name servers checked, every test with its outcome per name server, and
 * the DNS queries the tests refer to by ID.
 */
readonly class ItDnsValidation
{
    /**
     * @param list<ItDnsNameserver> $nameservers
     * @param list<ItDnsTest>       $tests
     * @param list<ItDnsQuery>      $queries
     */
    public function __construct(
        public string $domain,
        public ItDnsCheckStatus $status,
        public string $validationId,
        public \DateTimeImmutable $validationDate,
        public array $nameservers = [],
        public array $tests = [],
        public array $queries = [],
        public ?string $version = null,
    ) {
    }

    /**
     * The tests with the given outcome, e.g. the failed ones.
     *
     * @return list<ItDnsTest>
     */
    public function testsWithStatus(ItDnsCheckStatus $status): array
    {
        return array_values(array_filter($this->tests, static fn (ItDnsTest $t): bool => $t->status === $status));
    }
}
