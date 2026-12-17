<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Command\AbstractCommand;
use Eppresso\Enum\Eurid\EuridTransferCodeAction;
use Eppresso\Response\Eurid\EuridDomainInfoResponse;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EURid domain:info (Registration Guidelines Part 2, June 2026, §6.4).
 *
 * With $authInfo, the transfer code of a domain of another Registrar: the reply has no contact
 * details. With $transferCode, authInfo:info requests or cancels the transfer code of a domain
 * of the Registrar's own portfolio. The two are mutually exclusive (2001). Only a plain info is
 * retry-safe: a request generates a code.
 *
 * @extends AbstractCommand<EuridDomainInfoResponse>
 */
final class EuridDomainInfo extends AbstractCommand
{
    /**
     * @throws \InvalidArgumentException If both an authInfo and a transfer code action are given.
     */
    public function __construct(
        public readonly string $name,
        public readonly ?string $authInfo = null,
        public readonly ?EuridTransferCodeAction $transferCode = null,
    ) {
        parent::__construct();

        if ($authInfo !== null && $transferCode !== null) {
            throw new \InvalidArgumentException(
                'EURid domain info: a transfer code cannot be requested or cancelled together with an authInfo (2001).',
            );
        }
    }

    public function isRetrySafe(): bool
    {
        return $this->transferCode === null;
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $info = $command->appendChild($dom->createElement('info'));
        $domainInfo = $info->appendChild($dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:info'));
        $domainInfo->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $this->name));

        if ($this->authInfo !== null) {
            $authInfo = $domainInfo->appendChild($dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:authInfo'));
            $authInfo->appendChild(
                XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:pw', $this->authInfo),
            );
        }

        if ($this->transferCode !== null) {
            $extension = $command->appendChild($dom->createElement('extension'));
            $authInfo  = $extension->appendChild(
                $dom->createElementNS(EuridNamespaces::AUTH_INFO, 'authInfo:info'),
            );
            $authInfo->appendChild($dom->createElementNS(
                EuridNamespaces::AUTH_INFO,
                $this->transferCode === EuridTransferCodeAction::Request ? 'authInfo:request' : 'authInfo:cancel',
            ));
        }

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): EuridDomainInfoResponse
    {
        return EuridDomainInfoResponse::fromXmlParser($parser);
    }
}
