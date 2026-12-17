<?php

declare(strict_types=1);

namespace Eppresso\Command\ItCom;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainRestoreData;
use Eppresso\Response\ItCom\ItComDomainRestoreResponse;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\RgpXml;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * .it.com RGP restore request, encoded as domain:update + rgp:update.
 *
 * @extends AbstractCommand<ItComDomainRestoreResponse>
 */
final class ItComDomainRestore extends AbstractCommand
{
    public function __construct(public readonly ItComDomainRestoreData $data)
    {
        parent::__construct();
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $update = $dom->createElement('update');
        $command->appendChild($update);

        $domainUpdate = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:update');
        $update->appendChild($domainUpdate);
        $domainUpdate->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $this->data->name),
        );
        $domainUpdate->appendChild($dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:add'));
        $domainUpdate->appendChild($dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:rem'));
        $domainUpdate->appendChild($dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:chg'));

        $extension = $dom->createElement('extension');
        $command->appendChild($extension);
        if ($this->data->report !== null) {
            RgpXml::appendRestoreReport($dom, $extension, $this->data->report);
        } else {
            RgpXml::appendRestoreRequest($dom, $extension);
        }
        FeeXml::appendTransform($dom, $extension, 'update', $this->data->fee);

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): ItComDomainRestoreResponse
    {
        return ItComDomainRestoreResponse::fromXmlParser($parser);
    }
}
