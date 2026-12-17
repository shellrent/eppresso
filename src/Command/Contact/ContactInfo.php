<?php

declare(strict_types=1);

namespace Eppresso\Command\Contact;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Response\Contact\ContactInfoResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP contact:info command (RFC 5733 §3.1.2).
 *
 * Retrieves all information associated with a contact object.
 *
 * @extends AbstractCommand<ContactInfoResponse>
 * @implements ExtensibleCommand<ContactInfoResponse>
 */
final class ContactInfo extends AbstractCommand implements ExtensibleCommand
{
    use HasRequestExtensions;

    public function __construct(
        public readonly string $id,
        public readonly ?string $authInfo = null,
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

        $contactInfo = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:info');
        $info->appendChild($contactInfo);

        $contactInfo->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:id', $this->id));

        if ($this->authInfo !== null) {
            $authInfoEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:authInfo');
            $contactInfo->appendChild($authInfoEl);
            $authInfoEl->appendChild(
                XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:pw', $this->authInfo),
            );
        }

        $this->appendRequestExtensions($dom, $command);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): ContactInfoResponse
    {
        return ContactInfoResponse::fromXmlParser($parser);
    }
}
