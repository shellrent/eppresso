<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Response\Domain\DomainDeleteResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP domain:delete command (RFC 5731 §3.2.2).
 *
 * Deletes a domain object from the server.
 * The server may respond with 1000 (immediate) or 1001 (pending), both are successes.
 *
 * @extends AbstractCommand<DomainDeleteResponse>
 * @implements ExtensibleCommand<DomainDeleteResponse>
 */
final class DomainDelete extends AbstractCommand implements ExtensibleCommand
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

        $domainDelete = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:delete');
        $delete->appendChild($domainDelete);

        $domainDelete->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $this->name),
        );

        $this->appendRequestExtensions($dom, $command);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): DomainDeleteResponse
    {
        return DomainDeleteResponse::fromXmlParser($parser);
    }
}
