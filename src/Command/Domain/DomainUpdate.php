<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Domain\Dto\DomainUpdateData;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Model\Nameserver;
use Eppresso\Response\Domain\DomainUpdateResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP domain:update command (RFC 5731 §3.2.5).
 *
 * Updates an existing domain object. At least one of the three blocks
 * (add, rem, chg) must be non-empty, otherwise an \InvalidArgumentException
 * is thrown in the constructor.
 *
 * Empty blocks are omitted entirely from the generated XML.
 *
 * @extends AbstractCommand<DomainUpdateResponse>
 * @implements ExtensibleCommand<DomainUpdateResponse>
 */
final class DomainUpdate extends AbstractCommand implements ExtensibleCommand
{
    use HasRequestExtensions;

    /**
     * @throws \InvalidArgumentException If all of add, rem, and chg are empty.
     */
    /**
     * @param bool $extensionOnly The change is in an extension (e.g. an RGP restore, RFC 3915):
     *                            the update carries an empty <domain:chg/> and no other change.
     * @throws \InvalidArgumentException If there is no change, or changes with $extensionOnly.
     */
    public function __construct(
        public readonly DomainUpdateData $data,
        public readonly bool $extensionOnly = false,
    ) {
        parent::__construct();

        $hasAdd = $data->addNameservers !== [] || $data->addStatuses !== [] || $data->addContacts !== [];
        $hasRem = $data->remNameservers !== [] || $data->remStatuses !== [] || $data->remContacts !== [];
        $hasChg = $data->newRegistrant !== null || $data->newAuthInfo !== null;

        if ($extensionOnly && ($hasAdd || $hasRem || $hasChg)) {
            throw new \InvalidArgumentException('An extension-only DomainUpdate has no add, rem or chg change.');
        }

        if (!$extensionOnly && !$hasAdd && !$hasRem && !$hasChg) {
            throw new \InvalidArgumentException(
                'DomainUpdate requires at least one non-empty block: add, rem, or chg.',
            );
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
            XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $this->data->name),
        );

        // <add> block — omitted entirely if nothing to add
        $hasAdd = $this->data->addNameservers !== []
            || $this->data->addStatuses !== []
            || $this->data->addContacts !== [];
        if ($hasAdd) {
            $addEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:add');
            $domainUpdate->appendChild($addEl);

            if ($this->data->addNameservers !== []) {
                $nsEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:ns');
                $addEl->appendChild($nsEl);
                $this->appendNameservers($dom, $nsEl, $this->data->addNameservers);
            }

            foreach ($this->data->addContacts as $contact) {
                $contactEl = XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:contact', $contact->id);
                $contactEl->setAttribute('type', $contact->type->value);
                $addEl->appendChild($contactEl);
            }

            foreach ($this->data->addStatuses as $status) {
                $statusEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:status');
                $statusEl->setAttribute('s', $status->value);
                $addEl->appendChild($statusEl);
            }
        }

        // <rem> block — omitted entirely if nothing to remove
        $hasRem = $this->data->remNameservers !== []
            || $this->data->remStatuses !== []
            || $this->data->remContacts !== [];
        if ($hasRem) {
            $remEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:rem');
            $domainUpdate->appendChild($remEl);

            if ($this->data->remNameservers !== []) {
                $nsEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:ns');
                $remEl->appendChild($nsEl);
                $this->appendNameservers($dom, $nsEl, $this->data->remNameservers);
            }

            foreach ($this->data->remContacts as $contact) {
                $contactEl = XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:contact', $contact->id);
                $contactEl->setAttribute('type', $contact->type->value);
                $remEl->appendChild($contactEl);
            }

            foreach ($this->data->remStatuses as $status) {
                $statusEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:status');
                $statusEl->setAttribute('s', $status->value);
                $remEl->appendChild($statusEl);
            }
        }

        if ($this->extensionOnly) {
            $domainUpdate->appendChild($dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:chg'));
        }

        // <chg> block — omitted entirely if neither registrant nor authInfo changed
        if ($this->data->newRegistrant !== null || $this->data->newAuthInfo !== null) {
            $chgEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:chg');
            $domainUpdate->appendChild($chgEl);

            if ($this->data->newRegistrant !== null) {
                $chgEl->appendChild(
                    XmlBuilder::textElementNS(
                        $dom,
                        RfcNamespaces::DOMAIN,
                        'domain:registrant',
                        $this->data->newRegistrant,
                    ),
                );
            }

            if ($this->data->newAuthInfo !== null) {
                $authInfoEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:authInfo');
                $chgEl->appendChild($authInfoEl);
                $authInfoEl->appendChild(
                    XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:pw', $this->data->newAuthInfo),
                );
            }
        }

        $this->appendRequestExtensions($dom, $command);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    /**
     * Appends nameserver elements to the given parent element.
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

    public function parseResponse(XmlParser $parser): DomainUpdateResponse
    {
        return DomainUpdateResponse::fromXmlParser($parser);
    }
}
