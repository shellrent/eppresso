<?php

declare(strict_types=1);

namespace Eppresso\Command\ItCom;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCreateData;
use Eppresso\Model\Nameserver;
use Eppresso\Response\ItCom\ItComDomainCreateResponse;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\LaunchXml;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\SecDnsXml;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * .it.com domain:create command with optional secDNS-1.1 and fee-1.0 extensions.
 *
 * @extends AbstractCommand<ItComDomainCreateResponse>
 */
final class ItComDomainCreate extends AbstractCommand
{
    public function __construct(public readonly ItComDomainCreateData $data)
    {
        parent::__construct();
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();
        $base    = $this->data->base;

        $create = $dom->createElement('create');
        $command->appendChild($create);

        $domainCreate = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:create');
        $create->appendChild($domainCreate);

        $domainCreate->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $base->name));

        $periodEl = XmlBuilder::textElementNS(
            $dom,
            RfcNamespaces::DOMAIN,
            'domain:period',
            $base->period->toXmlValue(),
        );
        $periodEl->setAttribute('unit', $base->period->unit->value);
        $domainCreate->appendChild($periodEl);

        if ($base->nameservers !== []) {
            $nsEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:ns');
            $domainCreate->appendChild($nsEl);
            $this->appendNameservers($dom, $nsEl, $base->nameservers);
        }

        $domainCreate->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:registrant', $base->requireRegistrant()),
        );
        $this->appendContact($dom, $domainCreate, $base->adminContact, 'admin');
        $this->appendContact($dom, $domainCreate, $base->techContact, 'tech');
        $this->appendContact($dom, $domainCreate, $base->billingContact, 'billing');

        // authInfo is mandatory in the schema; an empty value is sent as <pw/>.
        $authInfoEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:authInfo');
        $domainCreate->appendChild($authInfoEl);
        $authInfoEl->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:pw', $base->authInfo),
        );

        if ($this->data->secDns !== null || $this->data->fee !== null || $this->data->launch !== null) {
            $extension = $dom->createElement('extension');
            $command->appendChild($extension);
            SecDnsXml::appendCreate($dom, $extension, $this->data->secDns);
            FeeXml::appendTransform($dom, $extension, 'create', $this->data->fee);
            if ($this->data->launch !== null) {
                LaunchXml::appendCreate($dom, $extension, $this->data->launch);
            }
        }

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    private function appendContact(\DOMDocument $dom, \DOMElement $parent, ?string $id, string $type): void
    {
        if ($id === null) {
            return;
        }

        $contactEl = XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:contact', $id);
        $contactEl->setAttribute('type', $type);
        $parent->appendChild($contactEl);
    }

    /**
     * @param array<string|Nameserver> $nameservers
     */
    private function appendNameservers(\DOMDocument $dom, \DOMElement $parent, array $nameservers): void
    {
        foreach ($nameservers as $ns) {
            if (is_string($ns)) {
                $parent->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:hostObj', $ns));
                continue;
            }

            $hostAttr = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:hostAttr');
            $parent->appendChild($hostAttr);
            $hostAttr->appendChild(
                XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:hostName', $ns->hostName),
            );
            foreach ($ns->addresses as $addr) {
                $addrEl = XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:hostAddr', $addr->address);
                $addrEl->setAttribute('ip', $addr->type->value);
                $hostAttr->appendChild($addrEl);
            }
        }
    }

    public function parseResponse(XmlParser $parser): ItComDomainCreateResponse
    {
        return ItComDomainCreateResponse::fromXmlParser($parser);
    }
}
