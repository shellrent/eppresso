<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Domain\Dto\DomainRenewData;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Response\Domain\DomainRenewResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP domain:renew command (RFC 5731 §3.2.3).
 *
 * Renews the registration period of an existing domain.
 * The current expiry date is required to prevent inadvertent multiple renewals.
 *
 * @extends AbstractCommand<DomainRenewResponse>
 * @implements ExtensibleCommand<DomainRenewResponse>
 */
final class DomainRenew extends AbstractCommand implements ExtensibleCommand
{
    use HasRequestExtensions;

    public function __construct(public readonly DomainRenewData $data)
    {
        parent::__construct();
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $renew = $dom->createElement('renew');
        $command->appendChild($renew);

        $domainRenew = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:renew');
        $renew->appendChild($domainRenew);

        $domainRenew->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $this->data->name),
        );

        // curExpDate must be serialized as Y-m-d (date only, no time component) per RFC 5731
        $domainRenew->appendChild(
            XmlBuilder::textElementNS(
                $dom,
                RfcNamespaces::DOMAIN,
                'domain:curExpDate',
                $this->data->currentExpiryDate->format('Y-m-d'),
            ),
        );

        $periodEl = XmlBuilder::textElementNS(
            $dom,
            RfcNamespaces::DOMAIN,
            'domain:period',
            $this->data->period->toXmlValue(),
        );
        $periodEl->setAttribute('unit', $this->data->period->unit->value);
        $domainRenew->appendChild($periodEl);

        $this->appendRequestExtensions($dom, $command);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): DomainRenewResponse
    {
        return DomainRenewResponse::fromXmlParser($parser);
    }
}
