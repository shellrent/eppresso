<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Model\Nameserver;
use Eppresso\Response\Domain\DomainCreateResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP domain:create command (RFC 5731 §3.2.1).
 *
 * Creates a new domain object on the server.
 * Nameservers supplied as strings are rendered as <domain:hostObj>;
 * Nameserver objects with addresses are rendered as <domain:hostAttr> with glue records.
 *
 * @extends AbstractCommand<DomainCreateResponse>
 * @implements ExtensibleCommand<DomainCreateResponse>
 */
final class DomainCreate extends AbstractCommand implements ExtensibleCommand
{
    use HasRequestExtensions;

    public function __construct(public readonly DomainCreateData $data)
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
            XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $this->data->name),
        );

        $periodEl = XmlBuilder::textElementNS(
            $dom,
            RfcNamespaces::DOMAIN,
            'domain:period',
            $this->data->period->toXmlValue(),
        );
        $periodEl->setAttribute('unit', $this->data->period->unit->value);
        $domainCreate->appendChild($periodEl);

        if ($this->data->nameservers !== []) {
            $nsEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:ns');
            $domainCreate->appendChild($nsEl);
            $this->appendNameservers($dom, $nsEl, $this->data->nameservers);
        }

        // Optional in RFC 5731: thin registries (e.g. Verisign .com and .net) have no contacts.
        if ($this->data->registrant !== null) {
            $domainCreate->appendChild(
                XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:registrant', $this->data->registrant),
            );
        }

        if ($this->data->adminContact !== null) {
            $contactEl = XmlBuilder::textElementNS(
                $dom,
                RfcNamespaces::DOMAIN,
                'domain:contact',
                $this->data->adminContact,
            );
            $contactEl->setAttribute('type', 'admin');
            $domainCreate->appendChild($contactEl);
        }

        if ($this->data->techContact !== null) {
            $contactEl = XmlBuilder::textElementNS(
                $dom,
                RfcNamespaces::DOMAIN,
                'domain:contact',
                $this->data->techContact,
            );
            $contactEl->setAttribute('type', 'tech');
            $domainCreate->appendChild($contactEl);
        }

        if ($this->data->billingContact !== null) {
            $contactEl = XmlBuilder::textElementNS(
                $dom,
                RfcNamespaces::DOMAIN,
                'domain:contact',
                $this->data->billingContact,
            );
            $contactEl->setAttribute('type', 'billing');
            $domainCreate->appendChild($contactEl);
        }

        // authInfo is mandatory in the schema; an empty value is sent as <pw/>.
        $authInfoEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:authInfo');
        $domainCreate->appendChild($authInfoEl);
        $authInfoEl->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:pw', $this->data->authInfo),
        );

        $this->appendRequestExtensions($dom, $command);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    /**
     * Appends nameserver elements to the given <domain:ns> parent.
     *
     * @param array<string|Nameserver> $nameservers
     */
    private function appendNameservers(\DOMDocument $dom, \DOMElement $parent, array $nameservers): void
    {
        foreach ($nameservers as $ns) {
            if (is_string($ns)) {
                $parent->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:hostObj', $ns));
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
