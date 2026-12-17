<?php

declare(strict_types=1);

namespace Eppresso\Model\Eurid;

/**
 * A name server group (nsgroup-1.1, Registration Guidelines Part 2, June 2026, chapter 7): a
 * named set of up to 9 name servers that domains link to instead of their own name servers.
 */
readonly class EuridNameServerGroup
{
    /**
     * @param list<string>       $nameservers Host names, in ACE form in info replies.
     * @param list<EuridIdnName> $idnNames    The Unicode forms of the IDN host names.
     */
    public function __construct(
        public string $name,
        public array $nameservers = [],
        public array $idnNames = [],
    ) {
    }
}
