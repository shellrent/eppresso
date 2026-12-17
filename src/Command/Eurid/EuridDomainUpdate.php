<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainUpdateData;
use Eppresso\Model\Nameserver;
use Eppresso\Response\Domain\DomainUpdateResponse;
use Eppresso\Xml\Eurid\EuridExtensionBuilder;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EURid domain:update command.
 *
 * Builds an EPP domain:update XML: name servers, tech contacts and the registrant in the RFC
 * part; on-site and reseller contacts, nsgroups, keygroup and the registrar reference in the
 * domain-ext:update block. The rules of §6.5 are checked by EuridDomainUpdateData.
 *
 * @extends AbstractCommand<DomainUpdateResponse>
 */
final class EuridDomainUpdate extends AbstractCommand
{
    /**
     * @throws \InvalidArgumentException If no changes are specified.
     */
    public function __construct(public readonly EuridDomainUpdateData $data)
    {
        parent::__construct();

        $base           = $data->base;
        $hasRfcChange   = $base->addNameservers !== [] || $base->addContacts !== []
            || $base->remNameservers !== [] || $base->remContacts !== []
            || $base->newRegistrant !== null;
        $hasEuridChange = $data->hasExtensionAdd()
            || $data->hasExtensionRem()
            || $data->newRegistrarReference !== null
            || $data->secDns !== null;

        if (!$hasRfcChange && !$hasEuridChange) {
            throw new \InvalidArgumentException('EuridDomainUpdate requires at least one change.');
        }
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
            XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $this->data->base->name),
        );

        // RFC <add> block
        $hasAdd = $this->data->base->addNameservers !== [] || $this->data->base->addContacts !== [];
        if ($hasAdd) {
            $addEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:add');
            $domainUpdate->appendChild($addEl);

            if ($this->data->base->addNameservers !== []) {
                $nsEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:ns');
                $addEl->appendChild($nsEl);
                $this->appendNameservers($dom, $nsEl, $this->data->base->addNameservers);
            }

            foreach ($this->data->base->addContacts as $contact) {
                $contactEl = XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:contact', $contact->id);
                $contactEl->setAttribute('type', $contact->type->value);
                $addEl->appendChild($contactEl);
            }
        }

        // RFC <rem> block
        $hasRem = $this->data->base->remNameservers !== [] || $this->data->base->remContacts !== [];
        if ($hasRem) {
            $remEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:rem');
            $domainUpdate->appendChild($remEl);

            if ($this->data->base->remNameservers !== []) {
                $nsEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:ns');
                $remEl->appendChild($nsEl);
                $this->appendNameservers($dom, $nsEl, $this->data->base->remNameservers);
            }

            foreach ($this->data->base->remContacts as $contact) {
                $contactEl = XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:contact', $contact->id);
                $contactEl->setAttribute('type', $contact->type->value);
                $remEl->appendChild($contactEl);
            }
        }

        // RFC <chg> block: only the registrant
        if ($this->data->base->newRegistrant !== null) {
            $chgEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:chg');
            $domainUpdate->appendChild($chgEl);

            $chgEl->appendChild(
                XmlBuilder::textElementNS(
                    $dom,
                    RfcNamespaces::DOMAIN,
                    'domain:registrant',
                    $this->data->base->newRegistrant,
                ),
            );
        }

        // <extension><domain-ext:update> — only when EURid fields change
        $extension = EuridExtensionBuilder::buildDomainUpdate($dom, $this->data);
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

    public function parseResponse(XmlParser $parser): DomainUpdateResponse
    {
        return DomainUpdateResponse::fromXmlParser($parser);
    }
}
