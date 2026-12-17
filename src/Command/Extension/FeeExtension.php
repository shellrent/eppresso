<?php

declare(strict_types=1);

namespace Eppresso\Command\Extension;

use Eppresso\Model\Fee\FeeCharge;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\Namespace\RfcNamespaces;

/**
 * <fee:create>, <fee:renew>, <fee:transfer> or <fee:update> (RFC 8748 §5.2): the fee the client
 * accepts.
 */
final readonly class FeeExtension implements RequestExtension
{
    /**
     * @param 'create'|'renew'|'transfer'|'update' $command
     */
    public function __construct(public string $command, public FeeCharge $charge)
    {
    }

    public function namespace(): string
    {
        return RfcNamespaces::FEE;
    }

    public function appendTo(\DOMDocument $dom, \DOMElement $extension): void
    {
        FeeXml::appendTransform($dom, $extension, $this->command, $this->charge);
    }
}
