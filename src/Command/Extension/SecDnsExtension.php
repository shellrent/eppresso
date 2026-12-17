<?php

declare(strict_types=1);

namespace Eppresso\Command\Extension;

use Eppresso\Model\SecDns\SecDnsData;
use Eppresso\Model\SecDns\SecDnsUpdateData;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\SecDnsXml;

/**
 * <secDNS:create> or <secDNS:update> (RFC 5910) of a domain create or update.
 */
final readonly class SecDnsExtension implements RequestExtension
{
    public function __construct(public SecDnsData|SecDnsUpdateData $data)
    {
    }

    public function namespace(): string
    {
        return RfcNamespaces::SEC_DNS;
    }

    public function appendTo(\DOMDocument $dom, \DOMElement $extension): void
    {
        if ($this->data instanceof SecDnsData) {
            SecDnsXml::appendCreate($dom, $extension, $this->data);
        } else {
            SecDnsXml::appendUpdate($dom, $extension, $this->data);
        }
    }
}
