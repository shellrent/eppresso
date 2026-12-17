<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Response\Eurid\EuridDnssecEligibilityResponse;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * EURid info DNSSEC eligibility (Registration Guidelines Part 2, June 2026, chapter 12): whether a
 * domain gets the DNSSEC discount.
 *
 * @extends AbstractEuridObjectCommand<EuridDnssecEligibilityResponse>
 */
final class EuridDnssecEligibilityInfo extends AbstractEuridObjectCommand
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
            EuridNamespaces::DNSSEC_ELIGIBILITY,
            'dnssecEligibility',
            fn (\DOMDocument $dom, \DOMElement $info) => self::appendTexts(
                $dom,
                $info,
                EuridNamespaces::DNSSEC_ELIGIBILITY,
                'dnssecEligibility:name',
                [$this->name],
            ),
        );
    }

    public function parseResponse(XmlParser $parser): EuridDnssecEligibilityResponse
    {
        return EuridDnssecEligibilityResponse::fromXmlParser($parser);
    }
}
