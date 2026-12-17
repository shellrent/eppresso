<?php

declare(strict_types=1);

namespace Eppresso\Response\Eurid;

use Eppresso\Exception\EppParseException;
use Eppresso\Model\Eurid\EuridRegistrationLimit;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Eurid\EuridXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from an EURid info registrationLimit (§10.4).
 */
readonly class EuridRegistrationLimitResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public EuridRegistrationLimit $limit,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws EppParseException If registrationLimit:infData is missing or a field is invalid.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $infData = EuridXml::element($parser, '//epp:response/epp:resData/registrationLimit:infData');
        if ($infData === null) {
            throw $parser->fieldException('Missing registrationLimit:infData', 'registrationLimit:infData');
        }

        return new self(ResponseMeta::fromXmlParser($parser), new EuridRegistrationLimit(
            monthlyRegistrations:    EuridXml::requiredInt($parser, 'registrationLimit:monthlyRegistrations', $infData),
            maxMonthlyRegistrations: EuridXml::optionalInt(
                $parser,
                'registrationLimit:maxMonthlyRegistrations',
                'registrationLimit:maxMonthlyRegistrations',
                $infData,
            ),
            limitedUntil:            $parser->optionalDate(
                'registrationLimit:limitedUntil',
                'registrationLimit:limitedUntil',
                $infData,
            ),
        ));
    }
}
