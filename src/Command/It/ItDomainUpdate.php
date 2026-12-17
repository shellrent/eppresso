<?php

declare(strict_types=1);

namespace Eppresso\Command\It;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Domain\Dto\It\ItDomainUpdateData;
use Eppresso\Response\It\ItDomainUpdateResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Enum\It\ItDomainUpdateOperation;
use Eppresso\Xml\RgpXml;
use Eppresso\Xml\SecDnsXml;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * Registro.it domain:update command (Technical Guidelines v4.0, §3.2.2 and §3.3).
 *
 * Sends one operation of ItDomainUpdateData: name servers always as hostAttr (glue only in
 * <add>, host names only in <rem>), client statuses, or a new Registrant with its authInfo;
 * a new authInfo goes in <chg>. DS records go in secDNS:update (§5.6); an update of DS records
 * alone has a <domain:update> with only the name. A restore is an empty <domain:chg/> with
 * rgp:update restore op="request" (§3.7.4).
 *
 * @extends AbstractCommand<ItDomainUpdateResponse>
 */
final class ItDomainUpdate extends AbstractCommand
{
    public function __construct(public readonly ItDomainUpdateData $data)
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

        $data = $this->data;
        if ($data->addNameservers !== [] || $data->addStatuses !== []) {
            $add = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:add');
            $domainUpdate->appendChild($add);
            $this->appendSection($dom, $add, $data->addNameservers, [], $data->addStatuses);
        }

        if ($data->removeNameservers !== [] || $data->removeStatuses !== []) {
            $rem = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:rem');
            $domainUpdate->appendChild($rem);
            $this->appendSection($dom, $rem, [], $data->removeNameservers, $data->removeStatuses);
        }

        $restore = $data->operation === ItDomainUpdateOperation::Restore;
        // A restore always carries <domain:chg>, empty unless a new authInfo is set (§3.7.4.2).
        if ($restore || $data->newRegistrant !== null || $data->newAuthInfo !== null) {
            $chg = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:chg');
            $domainUpdate->appendChild($chg);

            if ($data->newRegistrant !== null) {
                $chg->appendChild(
                    XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:registrant', $data->newRegistrant),
                );
            }
            if ($data->newAuthInfo !== null) {
                $authInfo = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:authInfo');
                $chg->appendChild($authInfo);
                $authInfo->appendChild(
                    XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:pw', $data->newAuthInfo),
                );
            }
        }

        if ($data->dsRecords !== null || $restore) {
            $extension = $dom->createElement('extension');
            $command->appendChild($extension);
            if ($data->dsRecords !== null) {
                SecDnsXml::appendUpdate($dom, $extension, $data->dsRecords);
            }
            if ($restore) {
                RgpXml::appendRestoreRequest($dom, $extension);
            }
        }

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): ItDomainUpdateResponse
    {
        return ItDomainUpdateResponse::fromXmlParser($parser);
    }

    /**
     * Appends <domain:ns> and <domain:status> to <domain:add> or <domain:rem>.
     *
     * @param list<\Eppresso\Model\Nameserver>  $nameservers With their addresses (add).
     * @param list<string>                      $hostNames   Names only (rem).
     * @param list<\Eppresso\Enum\DomainStatus> $statuses
     */
    private function appendSection(
        \DOMDocument $dom,
        \DOMElement $section,
        array $nameservers,
        array $hostNames,
        array $statuses,
    ): void {
        if ($nameservers !== [] || $hostNames !== []) {
            $ns = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:ns');
            $section->appendChild($ns);

            foreach ($nameservers as $nameserver) {
                $hostAttr = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:hostAttr');
                $ns->appendChild($hostAttr);
                $hostAttr->appendChild(
                    XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:hostName', $nameserver->hostName),
                );
                foreach ($nameserver->addresses as $address) {
                    $addr = XmlBuilder::textElementNS(
                        $dom,
                        RfcNamespaces::DOMAIN,
                        'domain:hostAddr',
                        $address->address,
                    );
                    $addr->setAttribute('ip', $address->type->value);
                    $hostAttr->appendChild($addr);
                }
            }
            foreach ($hostNames as $hostName) {
                $hostAttr = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:hostAttr');
                $ns->appendChild($hostAttr);
                $hostAttr->appendChild(
                    XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:hostName', $hostName),
                );
            }
        }

        foreach ($statuses as $status) {
            $el = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:status');
            $el->setAttribute('s', $status->value);
            $section->appendChild($el);
        }
    }
}
