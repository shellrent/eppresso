<?php

declare(strict_types=1);

namespace Eppresso\Command\ItCom;

use Eppresso\Command\AbstractCommand;
use Eppresso\Model\Launch\LaunchApplication;
use Eppresso\Response\ItCom\ItComDomainDeleteResponse;
use Eppresso\Xml\LaunchXml;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * .it.com domain:delete (§23), with <launch:delete> to delete an application (§25).
 *
 * @extends AbstractCommand<ItComDomainDeleteResponse>
 */
final class ItComDomainDelete extends AbstractCommand
{
    public function __construct(
        public readonly string $name,
        public readonly ?LaunchApplication $launch = null,
    ) {
        parent::__construct();
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $command->appendChild($dom->createElement('delete'))
            ->appendChild($dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:delete'))
            ->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $this->name));

        if ($this->launch !== null) {
            $extension = $command->appendChild($dom->createElement('extension'));
            LaunchXml::appendApplication($dom, $extension, 'delete', $this->launch);
        }

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): ItComDomainDeleteResponse
    {
        return ItComDomainDeleteResponse::fromXmlParser($parser);
    }
}
