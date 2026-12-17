<?php

declare(strict_types=1);

namespace Eppresso\Command\ItCom;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainUpdateData;
use Eppresso\Model\Nameserver;
use Eppresso\Response\ItCom\ItComDomainUpdateResponse;
use Eppresso\Xml\LaunchXml;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\SecDnsXml;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * .it.com domain:update command with optional secDNS-1.1 update extension.
 *
 * @extends AbstractCommand<ItComDomainUpdateResponse>
 */
final class ItComDomainUpdate extends AbstractCommand
{
    /**
     * @throws \InvalidArgumentException If no standard or secDNS changes are specified.
     */
    public function __construct(public readonly ItComDomainUpdateData $data)
    {
        parent::__construct();

        $base   = $data->base;
        $hasAdd = $base->addNameservers !== [] || $base->addStatuses !== [] || $base->addContacts !== [];
        $hasRem = $base->remNameservers !== [] || $base->remStatuses !== [] || $base->remContacts !== [];
        $hasChg = $base->newRegistrant !== null || $base->newAuthInfo !== null || $data->removeAuthInfo;

        if (!$hasAdd && !$hasRem && !$hasChg && $data->secDns === null) {
            throw new \InvalidArgumentException('ItComDomainUpdate requires a standard or SEC DNS change.');
        }
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();
        $base    = $this->data->base;

        $update = $dom->createElement('update');
        $command->appendChild($update);

        $domainUpdate = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:update');
        $update->appendChild($domainUpdate);
        $domainUpdate->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $base->name));

        $this->appendAdd($dom, $domainUpdate);
        $this->appendRem($dom, $domainUpdate);
        $this->appendChg($dom, $domainUpdate);

        if ($this->data->secDns !== null || $this->data->launch !== null) {
            $extension = $dom->createElement('extension');
            $command->appendChild($extension);
            if ($this->data->secDns !== null) {
                SecDnsXml::appendUpdate($dom, $extension, $this->data->secDns);
            }
            if ($this->data->launch !== null) {
                LaunchXml::appendApplication($dom, $extension, 'update', $this->data->launch);
            }
        }

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    private function appendAdd(\DOMDocument $dom, \DOMElement $domainUpdate): void
    {
        $base   = $this->data->base;
        $hasAdd = $base->addNameservers !== [] || $base->addStatuses !== [] || $base->addContacts !== [];
        if (!$hasAdd) {
            return;
        }

        $addEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:add');
        $domainUpdate->appendChild($addEl);

        if ($base->addNameservers !== []) {
            $nsEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:ns');
            $addEl->appendChild($nsEl);
            $this->appendNameservers($dom, $nsEl, $base->addNameservers);
        }

        foreach ($base->addContacts as $contact) {
            $contactEl = XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:contact', $contact->id);
            $contactEl->setAttribute('type', $contact->type->value);
            $addEl->appendChild($contactEl);
        }

        foreach ($base->addStatuses as $status) {
            $statusEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:status');
            $statusEl->setAttribute('s', $status->value);
            $addEl->appendChild($statusEl);
        }
    }

    private function appendRem(\DOMDocument $dom, \DOMElement $domainUpdate): void
    {
        $base   = $this->data->base;
        $hasRem = $base->remNameservers !== [] || $base->remStatuses !== [] || $base->remContacts !== [];
        if (!$hasRem) {
            return;
        }

        $remEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:rem');
        $domainUpdate->appendChild($remEl);

        if ($base->remNameservers !== []) {
            $nsEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:ns');
            $remEl->appendChild($nsEl);
            $this->appendNameservers($dom, $nsEl, $base->remNameservers);
        }

        foreach ($base->remContacts as $contact) {
            $contactEl = XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:contact', $contact->id);
            $contactEl->setAttribute('type', $contact->type->value);
            $remEl->appendChild($contactEl);
        }

        foreach ($base->remStatuses as $status) {
            $statusEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:status');
            $statusEl->setAttribute('s', $status->value);
            $remEl->appendChild($statusEl);
        }
    }

    private function appendChg(\DOMDocument $dom, \DOMElement $domainUpdate): void
    {
        $base = $this->data->base;
        if ($base->newRegistrant === null && $base->newAuthInfo === null && !$this->data->removeAuthInfo) {
            return;
        }

        $chgEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:chg');
        $domainUpdate->appendChild($chgEl);

        if ($base->newRegistrant !== null) {
            $chgEl->appendChild(
                XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:registrant', $base->newRegistrant),
            );
        }

        if ($base->newAuthInfo !== null || $this->data->removeAuthInfo) {
            $authInfoEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:authInfo');
            $chgEl->appendChild($authInfoEl);
            $authInfoEl->appendChild($base->newAuthInfo !== null
                ? XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:pw', $base->newAuthInfo)
                : $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:null'));
        }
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

    public function parseResponse(XmlParser $parser): ItComDomainUpdateResponse
    {
        return ItComDomainUpdateResponse::fromXmlParser($parser);
    }
}
