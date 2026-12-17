<?php

declare(strict_types=1);

namespace Eppresso\Response\Eurid;

use Eppresso\Exception\EppParseException;
use Eppresso\Model\Eurid\EuridDnssecEligibility;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Eurid\EuridXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from an EURid info DNSSEC eligibility (chapter 12).
 */
readonly class EuridDnssecEligibilityResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public EuridDnssecEligibility $eligibility,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws EppParseException If dnssecEligibility:infData or a mandatory element is missing.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $infData = EuridXml::element($parser, '//epp:response/epp:resData/dnssecEligibility:infData');
        if ($infData === null) {
            throw $parser->fieldException('Missing dnssecEligibility:infData', 'dnssecEligibility:infData');
        }

        $name = $parser->requiredText('dnssecEligibility:name', 'dnssecEligibility:name', $infData);

        return new self(ResponseMeta::fromXmlParser($parser), new EuridDnssecEligibility(
            name:     $name,
            eligible: EuridXml::flag($parser, 'dnssecEligibility:eligible', $infData),
            message:  $parser->optionalText('dnssecEligibility:msg', $infData) ?? '',
            code:     EuridXml::requiredInt($parser, 'dnssecEligibility:code', $infData),
            idn:      EuridXml::idnFor($parser, $name),
        ));
    }
}
