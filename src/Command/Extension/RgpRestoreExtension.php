<?php

declare(strict_types=1);

namespace Eppresso\Command\Extension;

use Eppresso\Model\Rgp\RestoreReport;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\RgpXml;

/**
 * <rgp:update> of a restore (RFC 3915 §4.2.5): the request, or the report when given.
 */
final readonly class RgpRestoreExtension implements RequestExtension
{
    public function __construct(public ?RestoreReport $report = null)
    {
    }

    public function namespace(): string
    {
        return RfcNamespaces::RGP;
    }

    public function appendTo(\DOMDocument $dom, \DOMElement $extension): void
    {
        if ($this->report !== null) {
            RgpXml::appendRestoreReport($dom, $extension, $this->report);
        } else {
            RgpXml::appendRestoreRequest($dom, $extension);
        }
    }
}
