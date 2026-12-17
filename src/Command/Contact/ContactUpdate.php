<?php

declare(strict_types=1);

namespace Eppresso\Command\Contact;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Model\PostalInfo;
use Eppresso\Response\Contact\ContactUpdateResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP contact:update command (RFC 5733 §3.2.3).
 *
 * Updates an existing contact object. The <add> and <rem> blocks carry status changes;
 * the <chg> block carries field changes (postalInfo, voice, fax, email, authInfo, disclose).
 * At least one change must be present, otherwise an \InvalidArgumentException is thrown.
 *
 * @extends AbstractCommand<ContactUpdateResponse>
 * @implements ExtensibleCommand<ContactUpdateResponse>
 */
final class ContactUpdate extends AbstractCommand implements ExtensibleCommand
{
    use HasRequestExtensions;

    /**
     * @throws \InvalidArgumentException If no changes are specified.
     */
    public function __construct(public readonly ContactUpdateData $data)
    {
        parent::__construct();

        $hasAdd = $data->addStatuses !== [];
        $hasRem = $data->remStatuses !== [];
        if (!$hasAdd && !$hasRem && !$data->hasChange()) {
            throw new \InvalidArgumentException(
                'ContactUpdate requires at least one change: add/rem statuses or chg fields.',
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
            XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:id', $this->data->id),
        );

        // <add> block — statuses only
        if ($this->data->addStatuses !== []) {
            $addEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:add');
            $contactUpdate->appendChild($addEl);
            foreach ($this->data->addStatuses as $status) {
                $statusEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:status');
                $statusEl->setAttribute('s', $status->value);
                $addEl->appendChild($statusEl);
            }
        }

        // <rem> block — statuses only
        if ($this->data->remStatuses !== []) {
            $remEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:rem');
            $contactUpdate->appendChild($remEl);
            foreach ($this->data->remStatuses as $status) {
                $statusEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:status');
                $statusEl->setAttribute('s', $status->value);
                $remEl->appendChild($statusEl);
            }
        }

        // <chg> block
        if ($this->data->hasChange()) {
            $chgEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:chg');
            $contactUpdate->appendChild($chgEl);

            if ($this->data->newPostalInfo !== null) {
                foreach ($this->data->newPostalInfo as $pi) {
                    $chgEl->appendChild($this->buildPostalInfo($dom, $pi));
                }
            }

            if ($this->data->removeVoice) {
                $chgEl->appendChild($dom->createElementNS(RfcNamespaces::CONTACT, 'contact:voice'));
            }

            if ($this->data->newVoice !== null) {
                $voiceEl = XmlBuilder::textElementNS(
                    $dom,
                    RfcNamespaces::CONTACT,
                    'contact:voice',
                    $this->data->newVoice->number,
                );
                if ($this->data->newVoice->ext !== null) {
                    $voiceEl->setAttribute('x', $this->data->newVoice->ext);
                }
                $chgEl->appendChild($voiceEl);
            }

            if ($this->data->removeFax) {
                $chgEl->appendChild($dom->createElementNS(RfcNamespaces::CONTACT, 'contact:fax'));
            }

            if ($this->data->newFax !== null) {
                $faxEl = XmlBuilder::textElementNS(
                    $dom,
                    RfcNamespaces::CONTACT,
                    'contact:fax',
                    $this->data->newFax->number,
                );
                if ($this->data->newFax->ext !== null) {
                    $faxEl->setAttribute('x', $this->data->newFax->ext);
                }
                $chgEl->appendChild($faxEl);
            }

            if ($this->data->newEmail !== null) {
                $chgEl->appendChild(
                    XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:email', $this->data->newEmail),
                );
            }

            if ($this->data->newAuthInfo !== null) {
                $authInfoEl = $dom->createElementNS(RfcNamespaces::CONTACT, 'contact:authInfo');
                $chgEl->appendChild($authInfoEl);
                $authInfoEl->appendChild(
                    XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:pw', $this->data->newAuthInfo),
                );
            }

            if ($this->data->newDisclose !== null) {
                $chgEl->appendChild($this->data->newDisclose->toXmlElement($dom, RfcNamespaces::CONTACT));
            }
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
        } elseif ($this->data->removeOrg) {
            $piEl->appendChild($dom->createElementNS(RfcNamespaces::CONTACT, 'contact:org'));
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

    public function parseResponse(XmlParser $parser): ContactUpdateResponse
    {
        return ContactUpdateResponse::fromXmlParser($parser);
    }
}
