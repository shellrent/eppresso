<?php

declare(strict_types=1);

namespace Eppresso\Command\It;

use Eppresso\Command\AbstractCommand;
use Eppresso\Response\It\ItDomainInfoResponse;
use Eppresso\Xml\Namespace\ItNamespaces;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * Registro.it domain:info command (Technical Guidelines v4.0, §4.2.2).
 *
 * With $withRegistrant the request carries <extdom:infContacts op="registrant"/> and the
 * response includes the Registrant data; the registry then requires the authInfo of the
 * domain. Guidelines v4.0 accept only "registrant" and "all", which return the same data;
 * "admin" and "tech" are rejected (2308, reason code 9090).
 *
 * @extends AbstractCommand<ItDomainInfoResponse>
 */
final class ItDomainInfo extends AbstractCommand
{
    /**
     * @throws \InvalidArgumentException If $withRegistrant is true and $authInfo is missing.
     */
    public function __construct(
        public readonly string $name,
        public readonly ?string $authInfo = null,
        public readonly bool $withRegistrant = false,
    ) {
        if ($withRegistrant && ($authInfo === null || $authInfo === '')) {
            throw new \InvalidArgumentException(
                'Registro.it requires the domain authInfo to return the Registrant (infContacts).',
            );
        }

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

        $info = $dom->createElement('info');
        $command->appendChild($info);

        $domainInfo = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:info');
        $info->appendChild($domainInfo);

        $nameEl = XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $this->name);
        $nameEl->setAttribute('hosts', 'all');
        $domainInfo->appendChild($nameEl);

        if ($this->authInfo !== null) {
            $authInfoEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:authInfo');
            $domainInfo->appendChild($authInfoEl);
            $authInfoEl->appendChild(
                XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:pw', $this->authInfo),
            );
        }

        if ($this->withRegistrant) {
            $extension = $dom->createElement('extension');
            $command->appendChild($extension);

            $infContacts = $dom->createElementNS(ItNamespaces::EXTDOM, 'extdom:infContacts');
            $infContacts->setAttribute('op', 'registrant');
            $extension->appendChild($infContacts);
        }

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): ItDomainInfoResponse
    {
        return ItDomainInfoResponse::fromXmlParser($parser);
    }
}
