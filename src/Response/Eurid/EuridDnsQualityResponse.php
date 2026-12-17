<?php

declare(strict_types=1);

namespace Eppresso\Response\Eurid;

use Eppresso\Exception\EppParseException;
use Eppresso\Model\Eurid\EuridDnsQuality;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Eurid\EuridXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from an EURid info dnsQuality (chapter 11).
 */
readonly class EuridDnsQualityResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public EuridDnsQuality $dnsQuality,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws EppParseException If dnsQuality:infData or a mandatory element is missing.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        EuridXml::registerNamespaces($parser);
        $base = '//epp:response/epp:resData/dnsQuality:infData/dnsQuality:';

        return new self(ResponseMeta::fromXmlParser($parser), new EuridDnsQuality(
            name:      $parser->requiredText($base . 'name', 'dnsQuality:name'),
            score:     $parser->requiredText($base . 'score', 'dnsQuality:score'),
            checkTime: $parser->optionalDate($base . 'checkTime', 'dnsQuality:checkTime'),
        ));
    }
}
