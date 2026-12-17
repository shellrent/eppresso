<?php

declare(strict_types=1);

namespace Eppresso\Command\Contact;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Enum\TransferOp;
use Eppresso\Response\Contact\ContactTransferResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP contact:transfer command (RFC 5733 §3.1.3, §3.2.4): request, approve, reject, cancel or
 * query the transfer of a contact. Only the query is retry-safe.
 *
 * @extends AbstractCommand<ContactTransferResponse>
 * @implements ExtensibleCommand<ContactTransferResponse>
 */
final class ContactTransfer extends AbstractCommand implements ExtensibleCommand
{
    use HasRequestExtensions;

    public function __construct(
        public readonly string $id,
        public readonly TransferOp $op,
        public readonly ?string $authInfo = null,
    ) {
        parent::__construct();
    }

    public function isRetrySafe(): bool
    {
        return $this->op === TransferOp::Query;
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $transfer = $command->appendChild($dom->createElement('transfer'));
        $transfer->setAttribute('op', $this->op->value);

        $contactTransfer = $transfer->appendChild($dom->createElementNS(RfcNamespaces::CONTACT, 'contact:transfer'));
        $contactTransfer->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:id', $this->id));

        if ($this->authInfo !== null) {
            $contactTransfer->appendChild($dom->createElementNS(RfcNamespaces::CONTACT, 'contact:authInfo'))
                ->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:pw', $this->authInfo));
        }

        $this->appendRequestExtensions($dom, $command);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): ContactTransferResponse
    {
        return ContactTransferResponse::fromXmlParser($parser);
    }
}
