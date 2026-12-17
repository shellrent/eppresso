<?php

declare(strict_types=1);

namespace Eppresso\Command\Contact;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Model\PostalInfo;
use Eppresso\Response\Contact\ContactCreateResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP contact:create command (RFC 5733 §3.2.1).
 *
 * Creates a new contact object on the server.
 * At least one PostalInfo block is required.
 *
 * @extends AbstractCommand<ContactCreateResponse>
 * @implements ExtensibleCommand<ContactCreateResponse>
 */
final class ContactCreate extends AbstractCommand implements ExtensibleCommand
{
    use HasRequestExtensions;

    /**
     * @throws \InvalidArgumentException If postalInfo array is empty.
     */
    public function __construct(public readonly ContactCreateData $data)
    {
        parent::__construct();

        if ($this->data->postalInfo === []) {
            throw new \InvalidArgumentException('ContactCreate requires at least one postal info block.');
        }
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $create = $dom->createElement('create');
        $command->appendChild($create);

        $contactCreate = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:create');
        $create->appendChild($contactCreate);

        $contactCreate->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:id', $this->data->id),
        );

        foreach ($this->data->postalInfo as $pi) {
            $contactCreate->appendChild($this->buildPostalInfo($dom, $pi));
        }

        if ($this->data->voice !== null) {
            $voiceEl = XmlBuilder::textElementNS(
                $dom,
                RfcNamespaces::CONTACT,
                'contact:voice',
                $this->data->voice->number,
            );
            if ($this->data->voice->ext !== null) {
                $voiceEl->setAttribute('x', $this->data->voice->ext);
            }
            $contactCreate->appendChild($voiceEl);
        }

        if ($this->data->fax !== null) {
            $faxEl = XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:fax', $this->data->fax->number);
            if ($this->data->fax->ext !== null) {
                $faxEl->setAttribute('x', $this->data->fax->ext);
            }
            $contactCreate->appendChild($faxEl);
        }

        $contactCreate->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:email', $this->data->email),
        );

        // authInfo is mandatory in the schema; an empty value is sent as <pw/>.
        $authInfoEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:authInfo');
        $contactCreate->appendChild($authInfoEl);
        $authInfoEl->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:pw', $this->data->authInfo),
        );

        if ($this->data->disclose !== null) {
            $contactCreate->appendChild($this->data->disclose->toXmlElement($dom, RfcNamespaces::CONTACT));
        }

        $this->appendRequestExtensions($dom, $command);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    private function buildPostalInfo(\DOMDocument $dom, PostalInfo $pi): \DOMElement
    {
        $piEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:postalInfo');
        $piEl->setAttribute('type', $pi->type->value);

        $piEl->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:name', $pi->name));

        if ($pi->org !== null) {
            $piEl->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:org', $pi->org));
        }

        $addrEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:addr');
        $piEl->appendChild($addrEl);

        foreach ($pi->addr->street as $street) {
            $addrEl->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:street', $street));
        }

        $addrEl->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:city', $pi->addr->city));

        if ($pi->addr->sp !== null) {
            $addrEl->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:sp', $pi->addr->sp));
        }

        if ($pi->addr->pc !== null) {
            $addrEl->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:pc', $pi->addr->pc));
        }

        $addrEl->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:cc', $pi->addr->cc));

        return $piEl;
    }

    public function parseResponse(XmlParser $parser): ContactCreateResponse
    {
        return ContactCreateResponse::fromXmlParser($parser);
    }
}
