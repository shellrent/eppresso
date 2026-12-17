<?php

declare(strict_types=1);

namespace Eppresso\Response\Eurid;

use Eppresso\Exception\EppParseException;
use Eppresso\Model\Eurid\EuridNameServerGroup;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Eurid\EuridXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from an EURid info of a name server group (§7.4.3): the name servers, in ACE form,
 * with the Unicode forms of the IDN ones (idn:mapping).
 */
readonly class EuridNsgroupInfoResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public EuridNameServerGroup $group,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws EppParseException If nsgroup:infData or its name is missing.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $infData = EuridXml::element($parser, '//epp:response/epp:resData/nsgroup:infData');
        if ($infData === null) {
            throw $parser->fieldException('Missing nsgroup:infData', 'nsgroup:infData');
        }

        return new self(ResponseMeta::fromXmlParser($parser), new EuridNameServerGroup(
            name:        $parser->requiredText('nsgroup:name', 'nsgroup:name', $infData),
            nameservers: EuridXml::texts($parser, 'nsgroup:ns', $infData),
            idnNames:    EuridXml::idnNames($parser),
        ));
    }
}
