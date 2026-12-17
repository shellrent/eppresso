<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactUpdateData;
use Eppresso\Model\PostalInfo;
use Eppresso\Response\Contact\ContactUpdateResponse;
use Eppresso\Xml\Eurid\EuridExtensionBuilder;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EURid contact:update command.
 *
 * Builds an EPP contact:update XML with the postalInfo, voice, fax and email changes, and
 * always the contact-ext:update extension, with an empty chg when no contact-ext field
 * (naturalPerson, lang, vat, whoisEmail, countryOfCitizenship) changes, as in the official
 * EURid examples. The rules of §5.4 are checked by
 * EuridContactUpdateData.
 *
 * @extends AbstractCommand<ContactUpdateResponse>
 */
final class EuridContactUpdate extends AbstractCommand
{
    /**
     * @throws \InvalidArgumentException If no changes are specified.
     */
    public function __construct(public readonly EuridContactUpdateData $data)
    {
        parent::__construct();

        if (!$this->hasRfcChanges() && !$data->hasExtensionChanges()) {
            throw new \InvalidArgumentException('EuridContactUpdate requires at least one change.');
        }
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $update = $dom->createElement('update');
        $command->appendChild($update);

        $contactUpdate = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:update');
        $update->appendChild($contactUpdate);

        $contactUpdate->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:id', $this->data->base->id),
        );

        // <chg> block — RFC contact fields
        if ($this->hasRfcChanges()) {
            $chgEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:chg');
            $contactUpdate->appendChild($chgEl);

            if ($this->data->base->newPostalInfo !== null) {
                foreach ($this->data->base->newPostalInfo as $pi) {
                    $chgEl->appendChild($this->buildPostalInfo($dom, $pi));
                }
            }

            if ($this->data->base->newVoice !== null) {
                $voiceEl = XmlBuilder::textElementNS(
                    $dom,
                    RfcNamespaces::CONTACT,
                    'contact:voice',
                    $this->data->base->newVoice->number,
                );
                if ($this->data->base->newVoice->ext !== null) {
                    $voiceEl->setAttribute('x', $this->data->base->newVoice->ext);
                }
                $chgEl->appendChild($voiceEl);
            }

            if ($this->data->base->newFax !== null) {
                $faxEl = XmlBuilder::textElementNS(
                    $dom,
                    RfcNamespaces::CONTACT,
                    'contact:fax',
                    $this->data->base->newFax->number,
                );
                if ($this->data->base->newFax->ext !== null) {
                    $faxEl->setAttribute('x', $this->data->base->newFax->ext);
                }
                $chgEl->appendChild($faxEl);
            }

            if ($this->data->base->newEmail !== null) {
                $chgEl->appendChild(
                    XmlBuilder::textElementNS(
                        $dom,
                        RfcNamespaces::CONTACT,
                        'contact:email',
                        $this->data->base->newEmail,
                    ),
                );
            }
        }

        // <extension><contact-ext:update>: always present, as in the EURid examples
        $command->appendChild(EuridExtensionBuilder::buildContactUpdate($dom, $this->data));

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

    /**
     * Whether the RFC part changes anything: EURid accepts postalInfo, voice, fax and email.
     */
    private function hasRfcChanges(): bool
    {
        return $this->data->base->newPostalInfo !== null
            || $this->data->base->newVoice !== null
            || $this->data->base->newFax !== null
            || $this->data->base->newEmail !== null;
    }

    public function parseResponse(XmlParser $parser): ContactUpdateResponse
    {
        return ContactUpdateResponse::fromXmlParser($parser);
    }
}
