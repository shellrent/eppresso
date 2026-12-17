<?php

declare(strict_types=1);

namespace Eppresso\Response\Eurid;

use Eppresso\Exception\EppParseException;
use Eppresso\Model\Eurid\EuridHitPoints;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Eurid\EuridXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from an EURid info registrarHitPoints (§10.3).
 */
readonly class EuridHitPointsResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public EuridHitPoints $hitPoints,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws EppParseException If registrarHitPoints:infData is missing or a field is invalid.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $infData = EuridXml::element($parser, '//epp:response/epp:resData/registrarHitPoints:infData');
        if ($infData === null) {
            throw $parser->fieldException('Missing registrarHitPoints:infData', 'registrarHitPoints:infData');
        }

        return new self(ResponseMeta::fromXmlParser($parser), new EuridHitPoints(
            hitPoints:    EuridXml::requiredInt($parser, 'registrarHitPoints:nbrHitPoints', $infData),
            maxHitPoints: EuridXml::requiredInt($parser, 'registrarHitPoints:maxNbrHitPoints', $infData),
            blockedUntil: $parser->optionalDate(
                'registrarHitPoints:blockedUntil',
                'registrarHitPoints:blockedUntil',
                $infData,
            ),
        ));
    }
}
