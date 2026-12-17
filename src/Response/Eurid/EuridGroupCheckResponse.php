<?php

declare(strict_types=1);

namespace Eppresso\Response\Eurid;

use Eppresso\Exception\EppParseException;
use Eppresso\Model\Eurid\EuridGroupAvailability;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Eurid\EuridXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from an EURid check of name server groups or key groups (§7.2.3, §8.3.3).
 */
readonly class EuridGroupCheckResponse extends AbstractResponse
{
    /**
     * @param list<EuridGroupAvailability> $results
     */
    public function __construct(
        ResponseMeta $meta,
        public array $results,
    ) {
        parent::__construct($meta);
    }

    /**
     * @param 'nsgroup'|'keygroup' $prefix
     * @throws EppParseException If a result has no name.
     */
    public static function fromXmlParserFor(XmlParser $parser, string $prefix): self
    {
        $results = [];
        $query = sprintf('//epp:response/epp:resData/%1$s:chkData/%1$s:cd', $prefix);
        foreach (EuridXml::elements($parser, $query) as $cd) {
            $name = EuridXml::element($parser, $prefix . ':name', $cd);
            if ($name === null) {
                throw $parser->fieldException(sprintf('Missing required field %s:name', $prefix), $prefix . ':name');
            }

            $results[] = new EuridGroupAvailability(
                name:      trim($name->textContent),
                available: in_array(strtolower($name->getAttribute('avail')), ['true', '1'], true),
                reason:    $parser->optionalText($prefix . ':reason', $cd),
            );
        }

        return new self(ResponseMeta::fromXmlParser($parser), $results);
    }
}
