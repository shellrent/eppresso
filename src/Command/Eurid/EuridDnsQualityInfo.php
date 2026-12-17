<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Response\Eurid\EuridDnsQualityResponse;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * EURid info dnsQuality (Registration Guidelines Part 2, June 2026, chapter 11): the DNSQuality score of a domain.
 *
 * @extends AbstractEuridObjectCommand<EuridDnsQualityResponse>
 */
final class EuridDnsQualityInfo extends AbstractEuridObjectCommand
{
    public function __construct(public readonly string $name)
    {
        parent::__construct();
    }

    public function isRetrySafe(): bool
    {
        return true;
    }

    public function toXml(): string
    {
        return $this->objectCommand(
            'info',
            EuridNamespaces::DNS_QUALITY,
            'dnsQuality',
            fn (\DOMDocument $dom, \DOMElement $info) => self::appendTexts(
                $dom,
                $info,
                EuridNamespaces::DNS_QUALITY,
                'dnsQuality:name',
                [$this->name],
            ),
        );
    }

    public function parseResponse(XmlParser $parser): EuridDnsQualityResponse
    {
        return EuridDnsQualityResponse::fromXmlParser($parser);
    }
}
