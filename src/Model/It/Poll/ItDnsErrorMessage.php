<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Enum\It\ItPollMessageType;

/**
 * "DNS check ended unsuccessfully" (extdom:dnsErrorMsgData): the DNS configuration of a create
 * or update failed the check of the Registry; with DS records, $secDns holds the DNSSEC tests.
 */
readonly class ItDnsErrorMessage implements ItPollMessage
{
    public function __construct(
        public ItDnsValidation $validation,
        public ?ItSecDnsValidation $secDns = null,
    ) {
    }

    public function type(): ItPollMessageType
    {
        return ItPollMessageType::DnsError;
    }
}
