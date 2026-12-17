<?php

declare(strict_types=1);

namespace Eppresso\Command\ItCom;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainTransferData;
use Eppresso\Enum\TransferOp;
use Eppresso\Response\ItCom\ItComDomainTransferResponse;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * .it.com domain:transfer command with optional fee-1.0 extension.
 *
 * @extends AbstractCommand<ItComDomainTransferResponse>
 */
final class ItComDomainTransfer extends AbstractCommand
{
    public function __construct(public readonly ItComDomainTransferData $data)
    {
        parent::__construct();
    }

    public function isRetrySafe(): bool
    {
        return $this->data->base->op === TransferOp::Query;
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();
        $base    = $this->data->base;

        $transfer = $dom->createElement('transfer');
        $transfer->setAttribute('op', $base->op->value);
        $command->appendChild($transfer);

        $domainTransfer = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:transfer');
        $transfer->appendChild($domainTransfer);
        $domainTransfer->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $base->name),
        );

        if ($base->period !== null) {
            $periodEl = XmlBuilder::textElementNS(
                $dom,
                RfcNamespaces::DOMAIN,
                'domain:period',
                $base->period->toXmlValue(),
            );
            $periodEl->setAttribute('unit', $base->period->unit->value);
            $domainTransfer->appendChild($periodEl);
        }

        if ($base->authInfo !== null) {
            $authInfoEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:authInfo');
            $domainTransfer->appendChild($authInfoEl);
            $pwEl = XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:pw', $base->authInfo);
            if ($base->authInfoRoid !== null) {
                $pwEl->setAttribute('roid', $base->authInfoRoid);
            }
            $authInfoEl->appendChild($pwEl);
        }

        if ($this->data->fee !== null) {
            $extension = $dom->createElement('extension');
            $command->appendChild($extension);
            FeeXml::appendTransform($dom, $extension, 'transfer', $this->data->fee);
        }

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): ItComDomainTransferResponse
    {
        return ItComDomainTransferResponse::fromXmlParser($parser);
    }
}
