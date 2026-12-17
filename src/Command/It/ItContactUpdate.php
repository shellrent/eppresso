<?php

declare(strict_types=1);

namespace Eppresso\Command\It;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Contact\Dto\It\ItContactUpdateData;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Response\Contact\ContactUpdateResponse;
use Eppresso\Xml\It\ItExtensionBuilder;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * Registro.it contact:update command (Technical Guidelines v4.0, §3.2.1).
 *
 * Changes statuses, address, voice, email, authInfo and consentForPublishing. The address is
 * sent in a postalInfo of type "loc" without name and org, which cannot be changed; the
 * extcon:update extension is added only when consentForPublishing changes.
 *
 * @extends AbstractCommand<ContactUpdateResponse>
 */
final class ItContactUpdate extends AbstractCommand
{
    /**
     * @throws \InvalidArgumentException If no changes are specified in either RFC or .it data.
     */
    public function __construct(public readonly ItContactUpdateData $data)
    {
        parent::__construct();

        $hasRfcChange = $data->base->addStatuses !== []
            || $data->base->remStatuses !== []
            || $data->newAddress !== null
            || $data->base->newVoice !== null
            || $data->base->newEmail !== null
            || $data->base->newAuthInfo !== null
            || $data->base->newDisclose !== null;

        if (!$hasRfcChange && $data->newConsentForPublishing === null) {
            throw new \InvalidArgumentException(
                'ItContactUpdate requires at least one change.',
            );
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

        // <add> block — statuses
        if ($this->data->base->addStatuses !== []) {
            $addEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:add');
            $contactUpdate->appendChild($addEl);
            foreach ($this->data->base->addStatuses as $status) {
                $statusEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:status');
                $statusEl->setAttribute('s', $status->value);
                $addEl->appendChild($statusEl);
            }
        }

        // <rem> block — statuses
        if ($this->data->base->remStatuses !== []) {
            $remEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:rem');
            $contactUpdate->appendChild($remEl);
            foreach ($this->data->base->remStatuses as $status) {
                $statusEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:status');
                $statusEl->setAttribute('s', $status->value);
                $remEl->appendChild($statusEl);
            }
        }

        // <chg> block
        $hasChg = $this->data->newAddress !== null
            || $this->data->base->newVoice !== null
            || $this->data->base->newEmail !== null
            || $this->data->base->newAuthInfo !== null
            || $this->data->base->newDisclose !== null;

        if ($hasChg) {
            $chgEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:chg');
            $contactUpdate->appendChild($chgEl);

            if ($this->data->newAddress !== null) {
                $chgEl->appendChild($this->buildAddressPostalInfo($dom, $this->data->newAddress));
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

            if ($this->data->base->newAuthInfo !== null) {
                $authInfoEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:authInfo');
                $chgEl->appendChild($authInfoEl);
                $authInfoEl->appendChild(
                    XmlBuilder::textElementNS(
                        $dom,
                        RfcNamespaces::CONTACT,
                        'contact:pw',
                        $this->data->base->newAuthInfo,
                    ),
                );
            }

            if ($this->data->base->newDisclose !== null) {
                $chgEl->appendChild(
                    $this->data->base->newDisclose->toXmlElement($dom, RfcNamespaces::CONTACT),
                );
            }
        }

        // <extension><extcon:update> — only when .it-specific fields change
        $extension = ItExtensionBuilder::buildContactUpdate($dom, $this->data->newConsentForPublishing);
        if ($extension !== null) {
            $command->appendChild($extension);
        }

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    /**
     * Builds <contact:postalInfo type="loc"> with only the address: name and org cannot change.
     */
    private function buildAddressPostalInfo(\DOMDocument $dom, Address $address): \DOMElement
    {
        $piEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:postalInfo');
        $piEl->setAttribute('type', PostalInfoType::Loc->value);

        $addrEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:addr');
        $piEl->appendChild($addrEl);

        foreach ($address->street as $street) {
            $addrEl->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:street', $street));
        }

        $addrEl->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:city', $address->city));

        if ($address->sp !== null) {
            $addrEl->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:sp', $address->sp));
        }

        if ($address->pc !== null) {
            $addrEl->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:pc', $address->pc));
        }

        $addrEl->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:cc', $address->cc));

        return $piEl;
    }

    public function parseResponse(XmlParser $parser): ContactUpdateResponse
    {
        return ContactUpdateResponse::fromXmlParser($parser);
    }
}
