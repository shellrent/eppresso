<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainTransferData;
use Eppresso\Enum\TransferOp;
use Eppresso\Response\Eurid\EuridDomainTransferResponse;
use Eppresso\Xml\Eurid\EuridExtensionBuilder;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EURid domain:transfer (Registration Guidelines Part 2, June 2026, §6.7): op=request with the
 * period, the transfer code and domain-ext:transfer/request, or op=query. Only the query is
 * retry-safe.
 *
 * @extends AbstractCommand<EuridDomainTransferResponse>
 */
final class EuridDomainTransfer extends AbstractCommand
{
    public function __construct(public readonly EuridDomainTransferData $data)
    {
        parent::__construct();
    }

    public function isRetrySafe(): bool
    {
        return $this->data->op === TransferOp::Query;
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $transfer = $dom->createElement('transfer');
        $transfer->setAttribute('op', $this->data->op->value);
        $command->appendChild($transfer);

        $domainTransfer = $transfer->appendChild($dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:transfer'));
        $domainTransfer->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $this->data->name),
        );

        if ($this->data->period !== null) {
            $period = XmlBuilder::textElementNS(
                $dom,
                RfcNamespaces::DOMAIN,
                'domain:period',
                $this->data->period->toXmlValue(),
            );
            $period->setAttribute('unit', $this->data->period->unit->value);
            $domainTransfer->appendChild($period);
        }

        if ($this->data->authInfo !== null) {
            $authInfo = $domainTransfer->appendChild($dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:authInfo'));
            $authInfo->appendChild(
                XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:pw', $this->data->authInfo),
            );
        }

        $extension = EuridExtensionBuilder::buildDomainTransfer($dom, $this->data);
        if ($extension !== null) {
            $command->appendChild($extension);
        }

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): EuridDomainTransferResponse
    {
        return EuridDomainTransferResponse::fromXmlParser($parser);
    }
}
