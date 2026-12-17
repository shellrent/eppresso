<?php

declare(strict_types=1);

namespace Eppresso\Command\Host;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Command\Host\Dto\HostUpdateData;
use Eppresso\Response\Host\HostUpdateResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP host:update command (RFC 5732 §3.2.3).
 *
 * Updates an existing host object. At least one of the three blocks (add, rem, chg)
 * must be non-empty, otherwise an \InvalidArgumentException is thrown.
 *
 * Empty blocks are omitted entirely from the generated XML.
 *
 * @see HostUpdateData for notes on renaming subordinate hosts.
 *
 * @extends AbstractCommand<HostUpdateResponse>
 * @implements ExtensibleCommand<HostUpdateResponse>
 */
final class HostUpdate extends AbstractCommand implements ExtensibleCommand
{
    use HasRequestExtensions;

    /**
     * @throws \InvalidArgumentException If all of add, rem, and chg are empty.
     */
    public function __construct(public readonly HostUpdateData $data)
    {
        parent::__construct();

        $hasAdd = $data->addAddresses !== [] || $data->addStatuses !== [];
        $hasRem = $data->remAddresses !== [] || $data->remStatuses !== [];
        $hasChg = $data->newName !== null;

        if (!$hasAdd && !$hasRem && !$hasChg) {
            throw new \InvalidArgumentException(
                'HostUpdate requires at least one non-empty block: add, rem, or chg.',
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

        $hostUpdate = $dom->createElementNS(RfcNamespaces::HOST, 'host:update');
        $update->appendChild($hostUpdate);

        $hostUpdate->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::HOST, 'host:name', $this->data->name),
        );

        // <add> block
        $hasAdd = $this->data->addAddresses !== [] || $this->data->addStatuses !== [];
        if ($hasAdd) {
            $addEl = $dom->createElementNS(RfcNamespaces::HOST, 'host:add');
            $hostUpdate->appendChild($addEl);

            foreach ($this->data->addAddresses as $addr) {
                $addrEl = XmlBuilder::textElementNS($dom, RfcNamespaces::HOST, 'host:addr', $addr->address);
                $addrEl->setAttribute('ip', $addr->type->value);
                $addEl->appendChild($addrEl);
            }

            foreach ($this->data->addStatuses as $status) {
                $statusEl = $dom->createElementNS(RfcNamespaces::HOST, 'host:status');
                $statusEl->setAttribute('s', $status->value);
                $addEl->appendChild($statusEl);
            }
        }

        // <rem> block
        $hasRem = $this->data->remAddresses !== [] || $this->data->remStatuses !== [];
        if ($hasRem) {
            $remEl = $dom->createElementNS(RfcNamespaces::HOST, 'host:rem');
            $hostUpdate->appendChild($remEl);

            foreach ($this->data->remAddresses as $addr) {
                $addrEl = XmlBuilder::textElementNS($dom, RfcNamespaces::HOST, 'host:addr', $addr->address);
                $addrEl->setAttribute('ip', $addr->type->value);
                $remEl->appendChild($addrEl);
            }

            foreach ($this->data->remStatuses as $status) {
                $statusEl = $dom->createElementNS(RfcNamespaces::HOST, 'host:status');
                $statusEl->setAttribute('s', $status->value);
                $remEl->appendChild($statusEl);
            }
        }

        // <chg> block
        if ($this->data->newName !== null) {
            $chgEl = $dom->createElementNS(RfcNamespaces::HOST, 'host:chg');
            $hostUpdate->appendChild($chgEl);
            $chgEl->appendChild(
                XmlBuilder::textElementNS($dom, RfcNamespaces::HOST, 'host:name', $this->data->newName),
            );
        }

        $this->appendRequestExtensions($dom, $command);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): HostUpdateResponse
    {
        return HostUpdateResponse::fromXmlParser($parser);
    }
}
