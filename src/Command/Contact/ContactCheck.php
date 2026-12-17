<?php

declare(strict_types=1);

namespace Eppresso\Command\Contact;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Response\Contact\ContactCheckResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP contact:check command (RFC 5733 §3.1.1).
 *
 * Queries the availability of one or more contact IDs.
 *
 * @extends AbstractCommand<ContactCheckResponse>
 * @implements ExtensibleCommand<ContactCheckResponse>
 */
final class ContactCheck extends AbstractCommand implements ExtensibleCommand
{
    use HasRequestExtensions;

    /**
     * @param array<string> $ids Contact IDs to check.
     */
    public function __construct(public readonly array $ids)
    {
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

        $check = $dom->createElement('check');
        $command->appendChild($check);

        $contactCheck = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:check');
        $check->appendChild($contactCheck);

        foreach ($this->ids as $id) {
            $contactCheck->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:id', $id));
        }

        $this->appendRequestExtensions($dom, $command);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): ContactCheckResponse
    {
        return ContactCheckResponse::fromXmlParser($parser);
    }
}
