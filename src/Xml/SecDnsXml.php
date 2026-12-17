<?php

declare(strict_types=1);

namespace Eppresso\Xml;

use Eppresso\Exception\EppParseException;
use Eppresso\Model\SecDns\DsData;
use Eppresso\Model\SecDns\KeyData;
use Eppresso\Model\SecDns\SecDnsData;
use Eppresso\Model\SecDns\SecDnsUpdateData;
use Eppresso\Xml\Namespace\RfcNamespaces;

/**
 * Builds and reads the DNSSEC extension of RFC 5910 (secDNS-1.1): DS Data Interface (dsData,
 * with an optional keyData) and Key Data Interface (keyData).
 *
 * @internal
 */
final class SecDnsXml
{
    public static function appendCreate(\DOMDocument $dom, \DOMElement $extension, ?SecDnsData $data): void
    {
        if ($data === null) {
            return;
        }

        $create = $dom->createElementNS(RfcNamespaces::SEC_DNS, 'secDNS:create');
        $extension->appendChild($create);

        if ($data->maxSigLife !== null) {
            $create->appendChild(
                XmlBuilder::textElementNS(
                    $dom,
                    RfcNamespaces::SEC_DNS,
                    'secDNS:maxSigLife',
                    (string) $data->maxSigLife,
                ),
            );
        }

        foreach ($data->dsData as $dsData) {
            $create->appendChild(self::dsDataElement($dom, $dsData));
        }

        foreach ($data->keyData as $keyData) {
            $create->appendChild(self::keyDataElement($dom, $keyData));
        }
    }

    public static function appendUpdate(\DOMDocument $dom, \DOMElement $extension, ?SecDnsUpdateData $data): void
    {
        if ($data === null) {
            return;
        }

        $update = $dom->createElementNS(RfcNamespaces::SEC_DNS, 'secDNS:update');
        $extension->appendChild($update);

        if ($data->removeAll || $data->remDsData !== [] || $data->remKeyData !== []) {
            $rem = $dom->createElementNS(RfcNamespaces::SEC_DNS, 'secDNS:rem');
            $update->appendChild($rem);

            if ($data->removeAll) {
                $rem->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::SEC_DNS, 'secDNS:all', 'true'));
            }

            foreach ($data->remDsData as $dsData) {
                $rem->appendChild(self::dsDataElement($dom, $dsData));
            }

            foreach ($data->remKeyData as $keyData) {
                $rem->appendChild(self::keyDataElement($dom, $keyData));
            }
        }

        if ($data->addDsData !== [] || $data->addKeyData !== []) {
            $add = $dom->createElementNS(RfcNamespaces::SEC_DNS, 'secDNS:add');
            $update->appendChild($add);

            foreach ($data->addDsData as $dsData) {
                $add->appendChild(self::dsDataElement($dom, $dsData));
            }

            foreach ($data->addKeyData as $keyData) {
                $add->appendChild(self::keyDataElement($dom, $keyData));
            }
        }

        if ($data->maxSigLife !== null) {
            $chg = $dom->createElementNS(RfcNamespaces::SEC_DNS, 'secDNS:chg');
            $update->appendChild($chg);
            $chg->appendChild(
                XmlBuilder::textElementNS(
                    $dom,
                    RfcNamespaces::SEC_DNS,
                    'secDNS:maxSigLife',
                    (string) $data->maxSigLife,
                ),
            );
        }
    }

    /**
     * Reads the <secDNS:dsData> children of $container.
     *
     * @return list<DsData>
     * @throws EppParseException If a field is missing or not a number.
     */
    public static function dsData(XmlParser $parser, \DOMElement $container): array
    {
        $dsData = [];
        foreach ($parser->getXPath()->query('secDNS:dsData', $container) ?: [] as $node) {
            if (!$node instanceof \DOMElement) {
                continue;
            }
            $dsData[] = new DsData(
                keyTag:     self::integer($parser, 'secDNS:keyTag', $node),
                alg:        self::integer($parser, 'secDNS:alg', $node),
                digestType: self::integer($parser, 'secDNS:digestType', $node),
                digest:     (string) preg_replace(
                    '/\s+/',
                    '',
                    $parser->requiredText('secDNS:digest', 'secDNS:digest', $node),
                ),
                keyData:    self::keyData($parser, $node)[0] ?? null,
            );
        }

        return $dsData;
    }

    /**
     * Reads the <secDNS:keyData> children of $container (a secDNS:infData, a dsData, a
     * poll payload...).
     *
     * @return list<KeyData>
     * @throws EppParseException If a field is missing or not a number.
     */
    public static function keyData(XmlParser $parser, \DOMElement $container): array
    {
        $keyData = [];
        foreach ($parser->getXPath()->query('secDNS:keyData', $container) ?: [] as $node) {
            if (!$node instanceof \DOMElement) {
                continue;
            }
            $keyData[] = new KeyData(
                flags:    self::integer($parser, 'secDNS:flags', $node),
                protocol: self::integer($parser, 'secDNS:protocol', $node),
                alg:      self::integer($parser, 'secDNS:alg', $node),
                pubKey:   (string) preg_replace(
                    '/\s+/',
                    '',
                    $parser->requiredText('secDNS:pubKey', 'secDNS:pubKey', $node),
                ),
            );
        }

        return $keyData;
    }

    /**
     * @throws EppParseException
     */
    private static function integer(XmlParser $parser, string $query, \DOMElement $context): int
    {
        $text = $parser->requiredText($query, $query, $context);
        if (!ctype_digit($text)) {
            throw $parser->fieldException(sprintf('Invalid number "%s" for %s', $text, $query), $query, $text);
        }

        return (int) $text;
    }

    private static function dsDataElement(\DOMDocument $dom, DsData $dsData): \DOMElement
    {
        $dsDataEl = $dom->createElementNS(RfcNamespaces::SEC_DNS, 'secDNS:dsData');
        $dsDataEl->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::SEC_DNS, 'secDNS:keyTag', (string) $dsData->keyTag),
        );
        $dsDataEl->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::SEC_DNS, 'secDNS:alg', (string) $dsData->alg),
        );
        $dsDataEl->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::SEC_DNS, 'secDNS:digestType', (string) $dsData->digestType),
        );
        $dsDataEl->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::SEC_DNS, 'secDNS:digest', $dsData->digest),
        );

        if ($dsData->keyData !== null) {
            $dsDataEl->appendChild(self::keyDataElement($dom, $dsData->keyData));
        }

        return $dsDataEl;
    }

    private static function keyDataElement(\DOMDocument $dom, KeyData $keyData): \DOMElement
    {
        $keyDataEl = $dom->createElementNS(RfcNamespaces::SEC_DNS, 'secDNS:keyData');
        foreach (
            [
                'secDNS:flags'    => (string) $keyData->flags,
                'secDNS:protocol' => (string) $keyData->protocol,
                'secDNS:alg'      => (string) $keyData->alg,
                // base64: whitespace is not significant, so the key is sent without it.
                'secDNS:pubKey'   => (string) preg_replace('/\s+/', '', $keyData->pubKey),
            ] as $name => $value
        ) {
            $keyDataEl->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::SEC_DNS, $name, $value));
        }

        return $keyDataEl;
    }
}
