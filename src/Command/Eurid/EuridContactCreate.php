<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactCreateData;
use Eppresso\Model\PostalInfo;
use Eppresso\Response\Contact\ContactCreateResponse;
use Eppresso\Xml\Eurid\EuridExtensionBuilder;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EURid contact:create command.
 *
 * Builds an EPP contact:create XML that includes the mandatory contact-ext:create
 * extension block required by EURid for all contacts.
 *
 * The <extension><contact-ext:create> block contains, in the order of contact-ext-1.4.xsd:
 * type, vat (optional), lang, whoisEmail (optional, registrant only), naturalPerson and
 * countryOfCitizenship (registrants who are natural persons). The rules of §5.2 are checked by
 * EuridContactCreateData.
 *
 * @extends AbstractCommand<ContactCreateResponse>
 */
final class EuridContactCreate extends AbstractCommand
{
    public function __construct(public readonly EuridContactCreateData $data)
    {
        parent::__construct();
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        // <create><contact:create>...</contact:create></create>
        $create = $dom->createElement('create');
        $command->appendChild($create);

        $contactCreate = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:create');
        $create->appendChild($contactCreate);

        $contactCreate->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:id', $this->data->base->id),
        );

        foreach ($this->data->base->postalInfo as $pi) {
            $contactCreate->appendChild($this->buildPostalInfo($dom, $pi));
        }

        if ($this->data->base->voice !== null) {
            $voiceEl = XmlBuilder::textElementNS(
                $dom,
                RfcNamespaces::CONTACT,
                'contact:voice',
                $this->data->base->voice->number,
            );
            if ($this->data->base->voice->ext !== null) {
                $voiceEl->setAttribute('x', $this->data->base->voice->ext);
            }
            $contactCreate->appendChild($voiceEl);
        }

        if ($this->data->base->fax !== null) {
            $faxEl = XmlBuilder::textElementNS(
                $dom,
                RfcNamespaces::CONTACT,
                'contact:fax',
                $this->data->base->fax->number,
            );
            if ($this->data->base->fax->ext !== null) {
                $faxEl->setAttribute('x', $this->data->base->fax->ext);
            }
            $contactCreate->appendChild($faxEl);
        }

        $contactCreate->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:email', $this->data->base->email),
        );

        // authInfo is mandatory in the schema; an empty value is sent as <pw/>.
        $authInfoEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:authInfo');
        $contactCreate->appendChild($authInfoEl);
        $authInfoEl->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:pw', $this->data->base->authInfo),
        );

        // <extension><contact-ext:create>...</contact-ext:create></extension>
        $extension = EuridExtensionBuilder::buildContactCreate($dom, $this->data);
        $command->appendChild($extension);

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
