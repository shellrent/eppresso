<?php

declare(strict_types=1);

namespace Eppresso\Command\Host;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Response\Host\HostInfoResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP host:info command (RFC 5732 §3.1.2).
 *
 * Retrieves all information associated with a host object.
 *
 * @extends AbstractCommand<HostInfoResponse>
 * @implements ExtensibleCommand<HostInfoResponse>
 */
final class HostInfo extends AbstractCommand implements ExtensibleCommand
{
    use HasRequestExtensions;

    public function __construct(public readonly string $name)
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

        $info = $dom->createElement('info');
        $command->appendChild($info);

        $hostInfo = $dom->createElementNS(RfcNamespaces::HOST, 'host:info');
        $info->appendChild($hostInfo);

        $hostInfo->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::HOST, 'host:name', $this->name));

        $this->appendRequestExtensions($dom, $command);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): HostInfoResponse
    {
        return HostInfoResponse::fromXmlParser($parser);
    }
}
