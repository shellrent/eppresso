<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Domain\Dto\DomainTransferData;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Enum\TransferOp;
use Eppresso\Response\Domain\DomainTransferResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP domain:transfer command (RFC 5731 §3.2.4).
 *
 * Manages domain transfers between registrars. The op attribute controls the operation:
 * - request: Initiate a transfer (requires authInfo).
 * - approve: Approve a pending transfer.
 * - reject: Reject a pending transfer.
 * - cancel: Cancel a pending transfer.
 * - query: Query the status of a pending transfer.
 *
 * @extends AbstractCommand<DomainTransferResponse>
 * @implements ExtensibleCommand<DomainTransferResponse>
 */
final class DomainTransfer extends AbstractCommand implements ExtensibleCommand
{
    use HasRequestExtensions;

    public function __construct(public readonly DomainTransferData $data)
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

        if ($this->data->period !== null) {
            $periodEl = XmlBuilder::textElementNS(
                $dom,
                RfcNamespaces::DOMAIN,
                'domain:period',
                $this->data->period->toXmlValue(),
            );
            $periodEl->setAttribute('unit', $this->data->period->unit->value);
            $domainTransfer->appendChild($periodEl);
        }

        if ($this->data->authInfo !== null) {
            $authInfoEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:authInfo');
            $domainTransfer->appendChild($authInfoEl);
            $pwEl = XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:pw', $this->data->authInfo);
            if ($this->data->authInfoRoid !== null) {
                $pwEl->setAttribute('roid', $this->data->authInfoRoid);
            }
            $authInfoEl->appendChild($pwEl);
        }

        $this->appendRequestExtensions($dom, $command);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): DomainTransferResponse
    {
        return DomainTransferResponse::fromXmlParser($parser);
    }
}
