<?php

declare(strict_types=1);

namespace Eppresso\Command\ItCom;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainRenewData;
use Eppresso\Response\ItCom\ItComDomainRenewResponse;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * .it.com domain:renew command with optional fee-1.0 extension.
 *
 * @extends AbstractCommand<ItComDomainRenewResponse>
 */
final class ItComDomainRenew extends AbstractCommand
{
    public function __construct(public readonly ItComDomainRenewData $data)
    {
        parent::__construct();
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();
        $base    = $this->data->base;

        $renew = $dom->createElement('renew');
        $command->appendChild($renew);

        $domainRenew = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:renew');
        $renew->appendChild($domainRenew);
        $domainRenew->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $base->name));
        $domainRenew->appendChild(
            XmlBuilder::textElementNS(
                $dom,
                RfcNamespaces::DOMAIN,
                'domain:curExpDate',
                $base->currentExpiryDate->format('Y-m-d'),
            ),
        );

        $periodEl = XmlBuilder::textElementNS(
            $dom,
            RfcNamespaces::DOMAIN,
            'domain:period',
            $base->period->toXmlValue(),
        );
        $periodEl->setAttribute('unit', $base->period->unit->value);
        $domainRenew->appendChild($periodEl);

        if ($this->data->fee !== null) {
            $extension = $dom->createElement('extension');
            $command->appendChild($extension);
            FeeXml::appendTransform($dom, $extension, 'renew', $this->data->fee);
        }

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): ItComDomainRenewResponse
    {
        return ItComDomainRenewResponse::fromXmlParser($parser);
    }
}
