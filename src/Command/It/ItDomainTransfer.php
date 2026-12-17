<?php

declare(strict_types=1);

namespace Eppresso\Command\It;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Domain\Dto\It\ItDomainTransferData;
use Eppresso\Enum\TransferOp;
use Eppresso\Response\It\ItDomainTransferResponse;
use Eppresso\Xml\Namespace\ItNamespaces;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * Registro.it domain:transfer command (Technical Guidelines v4.0, §3.4, §3.5 and §4.2.3): the
 * operations of ItDomainTransferData, with extdom:trade for a transfer-trade. No period: .it
 * domains are renewed automatically.
 *
 * @extends AbstractCommand<ItDomainTransferResponse>
 */
final class ItDomainTransfer extends AbstractCommand
{
    public function __construct(public readonly ItDomainTransferData $data)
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

        $domainTransfer = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:transfer');
        $transfer->appendChild($domainTransfer);
        $domainTransfer->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $this->data->name),
        );

        if ($this->data->authInfo !== null) {
            $authInfo = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:authInfo');
            $domainTransfer->appendChild($authInfo);
            $authInfo->appendChild(
                XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:pw', $this->data->authInfo),
            );
        }

        $trade = $this->data->trade;
        if ($trade !== null) {
            $extension = $dom->createElement('extension');
            $command->appendChild($extension);

            $tradeEl = $dom->createElementNS(ItNamespaces::EXTDOM, 'extdom:trade');
            $extension->appendChild($tradeEl);
            $transferTrade = $dom->createElementNS(ItNamespaces::EXTDOM, 'extdom:transferTrade');
            $tradeEl->appendChild($transferTrade);
            $transferTrade->appendChild(
                XmlBuilder::textElementNS($dom, ItNamespaces::EXTDOM, 'extdom:newRegistrant', $trade->newRegistrant),
            );
            $newAuthInfo = $dom->createElementNS(ItNamespaces::EXTDOM, 'extdom:newAuthInfo');
            $transferTrade->appendChild($newAuthInfo);
            $newAuthInfo->appendChild(
                XmlBuilder::textElementNS($dom, ItNamespaces::EXTDOM, 'extdom:pw', (string) $trade->newAuthInfo),
            );
        }

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): ItDomainTransferResponse
    {
        return ItDomainTransferResponse::fromXmlParser($parser);
    }
}
