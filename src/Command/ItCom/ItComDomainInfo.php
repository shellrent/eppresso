<?php

declare(strict_types=1);

namespace Eppresso\Command\ItCom;

use Eppresso\Command\AbstractCommand;
use Eppresso\Model\Launch\LaunchInfo;
use Eppresso\Response\ItCom\ItComDomainInfoResponse;
use Eppresso\Xml\LaunchXml;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * .it.com domain:info (§6), with <launch:info> to read an application (§25). The hosts attribute
 * is left out: "all" is its default (RFC 5731).
 *
 * @extends AbstractCommand<ItComDomainInfoResponse>
 */
final class ItComDomainInfo extends AbstractCommand
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $authInfo = null,
        public readonly ?LaunchInfo $launch = null,
    ) {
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

        $domainInfo = $command->appendChild($dom->createElement('info'))
            ->appendChild($dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:info'));
        $domainInfo->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $this->name));

        if ($this->authInfo !== null) {
            $domainInfo->appendChild($dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:authInfo'))
                ->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:pw', $this->authInfo));
        }

        if ($this->launch !== null) {
            $extension = $command->appendChild($dom->createElement('extension'));
            LaunchXml::appendInfo($dom, $extension, $this->launch);
        }

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): ItComDomainInfoResponse
    {
        return ItComDomainInfoResponse::fromXmlParser($parser);
    }
}
