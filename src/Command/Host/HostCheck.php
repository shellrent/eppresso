<?php

declare(strict_types=1);

namespace Eppresso\Command\Host;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Response\Host\HostCheckResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP host:check command (RFC 5732 §3.1.1).
 *
 * Queries the availability of one or more host names.
 *
 * @extends AbstractCommand<HostCheckResponse>
 * @implements ExtensibleCommand<HostCheckResponse>
 */
final class HostCheck extends AbstractCommand implements ExtensibleCommand
{
    use HasRequestExtensions;

    /**
     * @param array<string> $names Host names to check.
     */
    public function __construct(public readonly array $names)
    {
        parent::__construct();
    }

    public function isRetrySafe(): bool
    {
        return true;
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $check = $dom->createElement('check');
        $command->appendChild($check);

        $hostCheck = $dom->createElementNS(RfcNamespaces::HOST, 'host:check');
        $check->appendChild($hostCheck);

        foreach ($this->names as $name) {
            $hostCheck->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::HOST, 'host:name', $name));
        }

        $this->appendRequestExtensions($dom, $command);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): HostCheckResponse
    {
        return HostCheckResponse::fromXmlParser($parser);
    }
}
