<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Enum\DomainInfoHosts;
use Eppresso\Response\Domain\DomainInfoResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP domain:info command (RFC 5731 §3.1.2).
 *
 * Retrieves all information associated with a domain object.
 *
 * @extends AbstractCommand<DomainInfoResponse>
 * @implements ExtensibleCommand<DomainInfoResponse>
 */
final class DomainInfo extends AbstractCommand implements ExtensibleCommand
{
    use HasRequestExtensions;

    public function __construct(
        public readonly string $name,
        public readonly ?string $authInfo = null,
        public readonly ?string $roid = null,
        public readonly DomainInfoHosts $hosts = DomainInfoHosts::All,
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

        $info = $dom->createElement('info');
        $command->appendChild($info);

        $domainInfo = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:info');
        $info->appendChild($domainInfo);

        $nameEl = XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $this->name);
        $nameEl->setAttribute('hosts', $this->hosts->value);
        $domainInfo->appendChild($nameEl);

        if ($this->authInfo !== null) {
            $authInfoEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:authInfo');
            $domainInfo->appendChild($authInfoEl);

            $pw = XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:pw', $this->authInfo);
            if ($this->roid !== null) {
                $pw->setAttribute('roid', $this->roid);
            }
            $authInfoEl->appendChild($pw);
        }

        $this->appendRequestExtensions($dom, $command);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): DomainInfoResponse
    {
        return DomainInfoResponse::fromXmlParser($parser);
    }
}
