<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Model\It\ItDomainStatus;
use Eppresso\Enum\It\ItPollMessageType;

/**
 * "DNS check ended successfully with warning" (extdom:dnsWarningMsgData): the configuration was
 * accepted, the domain moved to $targetStatus, and $validation lists the warnings; with DS
 * records, $secDns holds the DNSSEC tests.
 */
readonly class ItDnsWarningMessage implements ItPollMessage
{
    public function __construct(
        public string $name,
        public ItDomainStatus $targetStatus,
        public ItDnsValidation $validation,
        public ?ItSecDnsValidation $secDns = null,
    ) {
    }

    public function type(): ItPollMessageType
    {
        return ItPollMessageType::DnsWarning;
    }
}
