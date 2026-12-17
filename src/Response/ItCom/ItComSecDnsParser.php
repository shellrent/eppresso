<?php

declare(strict_types=1);

namespace Eppresso\Response\ItCom;

use Eppresso\Exception\EppParseException;
use Eppresso\Model\SecDns\SecDnsData;
use Eppresso\Xml\SecDnsXml;
use Eppresso\Xml\XmlParser;

/**
 * Internal parser for secDNS-1.1 extension response data: DS records (with their optional key)
 * or keys only.
 */
final class ItComSecDnsParser
{
    /**
     * @throws EppParseException If a DS record or a key is incomplete.
     */
    public static function parseInfo(XmlParser $parser): ?SecDnsData
    {
        $nodes   = $parser->getXPath()->query('//epp:response/epp:extension/secDNS:infData');
        $infData = $nodes !== false ? $nodes->item(0) : null;
        if (!$infData instanceof \DOMElement) {
            return null;
        }

        $dsData  = SecDnsXml::dsData($parser, $infData);
        $keyData = $dsData === [] ? SecDnsXml::keyData($parser, $infData) : [];
        if ($dsData === [] && $keyData === []) {
            return null;
        }

        $maxSigLife = $parser->optionalText('secDNS:maxSigLife', $infData);

        return new SecDnsData(
            dsData:     $dsData,
            maxSigLife: $maxSigLife !== null ? (int) $maxSigLife : null,
            keyData:    $keyData,
        );
    }
}
