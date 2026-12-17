<?php

declare(strict_types=1);

namespace Eppresso\Command\It;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Contact\Dto\It\ItContactCreateData;
use Eppresso\Model\PostalInfo;
use Eppresso\Response\Contact\ContactCreateResponse;
use Eppresso\Xml\It\ItExtensionBuilder;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * Registro.it contact:create command (Technical Guidelines v4.0, §3.1.1).
 *
 * Every contact is a Registrant: the request carries one postalInfo of type "loc", no fax,
 * and the extcon:create extension with consentForPublishing and the Registrant data
 * (including schoolCode for edu.it). ItContactCreateData checks the v4.0 rules.
 *
 * @extends AbstractCommand<ContactCreateResponse>
 */
final class ItContactCreate extends AbstractCommand
{
    public function __construct(public readonly ItContactCreateData $data)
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

        $contactCreate->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:email', $this->data->base->email),
        );

        // authInfo is mandatory in the schema; an empty value is sent as <pw/>.
        $authInfoEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:authInfo');
        $contactCreate->appendChild($authInfoEl);
        $authInfoEl->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:pw', $this->data->base->authInfo),
        );

        if ($this->data->base->disclose !== null) {
            $contactCreate->appendChild(
                $this->data->base->disclose->toXmlElement($dom, RfcNamespaces::CONTACT),
            );
        }

        // <extension><extcon:create>...</extcon:create></extension>
        $extension = ItExtensionBuilder::buildContactCreate(
            doc:                 $dom,
            consentForPublishing: $this->data->consentForPublishing,
            registrant:          $this->data->registrant,
        );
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
