<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainDeleteData;
use Eppresso\Response\Eurid\EuridDomainDeleteResponse;
use Eppresso\Xml\Eurid\EuridExtensionBuilder;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EURid domain:delete command (Registration Guidelines Part 2, June 2026, §6.8).
 *
 * Sends domain-ext:delete with schedule/delDate or cancel; only the immediate mode sends a
 * plain domain:delete, which EURid executes at once. Not retry-safe: even a schedule changes
 * the domain.
 *
 * @extends AbstractCommand<EuridDomainDeleteResponse>
 */
final class EuridDomainDelete extends AbstractCommand
{
    public function __construct(public readonly EuridDomainDeleteData $data)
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
            XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $this->data->name),
        );

        $extension = EuridExtensionBuilder::buildDomainDelete($dom, $this->data);
        if ($extension !== null) {
            $command->appendChild($extension);
        }

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): EuridDomainDeleteResponse
    {
        return EuridDomainDeleteResponse::fromXmlParserFor($parser, $this->data->mode);
    }
}
