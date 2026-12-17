<?php

declare(strict_types=1);

namespace Eppresso\Command\Contact;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Response\Contact\ContactDeleteResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP contact:delete command (RFC 5733 §3.2.2).
 *
 * Deletes a contact object from the server.
 * Both 1000 (immediate) and 1001 (pending) are valid response codes.
 *
 * @extends AbstractCommand<ContactDeleteResponse>
 * @implements ExtensibleCommand<ContactDeleteResponse>
 */
final class ContactDelete extends AbstractCommand implements ExtensibleCommand
{
    use HasRequestExtensions;

    public function __construct(public readonly string $id)
    {
        parent::__construct();
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $delete = $dom->createElement('delete');
        $command->appendChild($delete);

        $contactDelete = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:delete');
        $delete->appendChild($contactDelete);

        $contactDelete->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:id', $this->id),
        );

        $this->appendRequestExtensions($dom, $command);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): ContactDeleteResponse
    {
        return ContactDeleteResponse::fromXmlParser($parser);
    }
}
