<?php

declare(strict_types=1);

namespace Eppresso\Command\Host;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Response\Host\HostDeleteResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP host:delete command (RFC 5732 §3.2.2).
 *
 * Deletes a host object from the server.
 * Both 1000 (immediate) and 1001 (pending) are valid response codes.
 *
 * @extends AbstractCommand<HostDeleteResponse>
 * @implements ExtensibleCommand<HostDeleteResponse>
 */
final class HostDelete extends AbstractCommand implements ExtensibleCommand
{
    use HasRequestExtensions;

    public function __construct(public readonly string $name)
    {
        parent::__construct();
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $delete = $dom->createElement('delete');
        $command->appendChild($delete);

        $hostDelete = $dom->createElementNS(RfcNamespaces::HOST, 'host:delete');
        $delete->appendChild($hostDelete);

        $hostDelete->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::HOST, 'host:name', $this->name),
        );

        $this->appendRequestExtensions($dom, $command);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): HostDeleteResponse
    {
        return HostDeleteResponse::fromXmlParser($parser);
    }
}
