<?php

declare(strict_types=1);

namespace Eppresso\Response\Eurid;

use Eppresso\Exception\EppParseException;
use Eppresso\Model\Eurid\EuridKeyGroup;
use Eppresso\Model\SecDns\KeyData;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Eurid\EuridXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from an EURid info of a key group (§8.5.3).
 */
readonly class EuridKeygroupInfoResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public EuridKeyGroup $group,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws EppParseException If keygroup:infData, its name or a field of a key is missing or invalid.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $infData = EuridXml::element($parser, '//epp:response/epp:resData/keygroup:infData');
        if ($infData === null) {
            throw $parser->fieldException('Missing keygroup:infData', 'keygroup:infData');
        }

        $keyData = [];
        foreach (EuridXml::elements($parser, 'keygroup:keyData', $infData) as $key) {
            $keyData[] = new KeyData(
                flags:    EuridXml::requiredInt($parser, 'keygroup:flags', $key),
                protocol: EuridXml::requiredInt($parser, 'keygroup:protocol', $key),
                alg:      EuridXml::requiredInt($parser, 'keygroup:alg', $key),
                pubKey:   (string) preg_replace(
                    '/\s+/',
                    '',
                    $parser->requiredText('keygroup:pubKey', 'keygroup:pubKey', $key),
                ),
            );
        }

        return new self(ResponseMeta::fromXmlParser($parser), new EuridKeyGroup(
            name:    $parser->requiredText('keygroup:name', 'keygroup:name', $infData),
            keyData: $keyData,
        ));
    }
}
