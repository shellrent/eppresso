<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainCreateData;
use Eppresso\Model\Nameserver;
use Eppresso\Response\Domain\DomainCreateResponse;
use Eppresso\Xml\Eurid\EuridExtensionBuilder;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EURid domain:create command.
 *
 * Builds an EPP domain:create XML following EURid-specific conventions:
 * - registrant, billing contact and tech contact (no admin contact);
 * - name servers as <domain:hostAttr> (EURid has no host objects);
 * - an optional <extension><domain-ext:create> block when on-site or reseller contacts,
 *   nsgroups, a keygroup or a registrar reference are specified.
 * The rules of §6.3 are checked by EuridDomainCreateData.
 *
 * @extends AbstractCommand<DomainCreateResponse>
 */
final class EuridDomainCreate extends AbstractCommand
{
    public function __construct(public readonly EuridDomainCreateData $data)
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

        $domainCreate = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:create');
        $create->appendChild($domainCreate);

        $domainCreate->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $this->data->base->name),
        );

        $periodEl = XmlBuilder::textElementNS(
            $dom,
            RfcNamespaces::DOMAIN,
            'domain:period',
            $this->data->base->period->toXmlValue(),
        );
        $periodEl->setAttribute('unit', $this->data->base->period->unit->value);
        $domainCreate->appendChild($periodEl);

        if ($this->data->base->nameservers !== []) {
            $nsEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:ns');
            $domainCreate->appendChild($nsEl);
            $this->appendNameservers($dom, $nsEl, $this->data->base->nameservers);
        }

        $domainCreate->appendChild(
            XmlBuilder::textElementNS(
                $dom,
                RfcNamespaces::DOMAIN,
                'domain:registrant',
                $this->data->base->requireRegistrant(),
            ),
        );

        // Billing contact: required, checked by EuridDomainCreateData
        $billingEl = XmlBuilder::textElementNS(
            $dom,
            RfcNamespaces::DOMAIN,
            'domain:contact',
            $this->data->base->billingContact ?? '',
        );
        $billingEl->setAttribute('type', 'billing');
        $domainCreate->appendChild($billingEl);

        if ($this->data->base->techContact !== null) {
            $contactEl = XmlBuilder::textElementNS(
                $dom,
                RfcNamespaces::DOMAIN,
                'domain:contact',
                $this->data->base->techContact,
            );
            $contactEl->setAttribute('type', 'tech');
            $domainCreate->appendChild($contactEl);
        }


        // authInfo is mandatory in the schema; an empty value is sent as <pw/>.
        $authInfoEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:authInfo');
        $domainCreate->appendChild($authInfoEl);
        $authInfoEl->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:pw', $this->data->base->authInfo),
        );

        // <extension><domain-ext:create> — only when EURid-specific data is present
        $extension = EuridExtensionBuilder::buildDomainCreate($dom, $this->data);
        if ($extension !== null) {
            $command->appendChild($extension);
        }

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    /**
     * @param array<string|Nameserver> $nameservers
     */
    private function appendNameservers(\DOMDocument $dom, \DOMElement $parent, array $nameservers): void
    {
        foreach ($nameservers as $ns) {
            if (is_string($ns)) {
                $hostAttr = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:hostAttr');
                $parent->appendChild($hostAttr);
                $hostAttr->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:hostName', $ns));
            } else {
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
    }

    public function parseResponse(XmlParser $parser): DomainCreateResponse
    {
        return DomainCreateResponse::fromXmlParser($parser);
    }
}
