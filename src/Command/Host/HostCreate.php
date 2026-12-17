<?php

declare(strict_types=1);

namespace Eppresso\Command\Host;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Command\Host\Dto\HostCreateData;
use Eppresso\Response\Host\HostCreateResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP host:create command (RFC 5732 §3.2.1).
 *
 * Creates a new host object on the server.
 * For external (non-subordinate) hosts, no IP addresses are required.
 * For subordinate hosts, at least one IP address is typically required by the registry.
 *
 * @extends AbstractCommand<HostCreateResponse>
 * @implements ExtensibleCommand<HostCreateResponse>
 */
final class HostCreate extends AbstractCommand implements ExtensibleCommand
{
    use HasRequestExtensions;

    public function __construct(public readonly HostCreateData $data)
    {
        parent::__construct();
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $create = $dom->createElement('create');
        $command->appendChild($create);

        $hostCreate = $dom->createElementNS(RfcNamespaces::HOST, 'host:create');
        $create->appendChild($hostCreate);

        $hostCreate->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::HOST, 'host:name', $this->data->name),
        );

        foreach ($this->data->addresses as $addr) {
            $addrEl = XmlBuilder::textElementNS($dom, RfcNamespaces::HOST, 'host:addr', $addr->address);
            $addrEl->setAttribute('ip', $addr->type->value);
            $hostCreate->appendChild($addrEl);
        }

        $this->appendRequestExtensions($dom, $command);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): HostCreateResponse
    {
        return HostCreateResponse::fromXmlParser($parser);
    }
}
