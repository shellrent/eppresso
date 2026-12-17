<?php

declare(strict_types=1);

namespace Eppresso\Response\Eurid;

use Eppresso\Enum\DomainStatus;
use Eppresso\Exception\EppParseException;
use Eppresso\Model\Eurid\EuridDomainAvailability;
use Eppresso\Model\Eurid\EuridIdnName;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\Domain\DomainCheckResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Eurid\EuridXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from an EURid domain:check (Registration Guidelines Part 2, June 2026, §6.2.3): the
 * RFC results with domain-ext:chkData (available date in quarantine, statuses), homoglyph:chkData
 * (blocking domains) and idn:mapping. The extensions are matched to the results by name, in ACE
 * or Unicode form.
 */
readonly class EuridDomainCheckResponse extends AbstractResponse
{
    /**
     * @param list<EuridDomainAvailability> $results
     */
    public function __construct(
        ResponseMeta $meta,
        public array $results,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws EppParseException If the XML is malformed or a field is invalid.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $rfc = DomainCheckResponse::fromXmlParser($parser);

        $extensions = EuridXml::elements($parser, '//epp:response/epp:extension/dext:chkData/dext:domain');
        $homoglyphs = EuridXml::elements(
            $parser,
            '//epp:response/epp:extension/homoglyph:chkData/homoglyph:domain',
        );

        $results = [];
        foreach ($rfc->results as $result) {
            $idn       = EuridXml::idnFor($parser, $result->name);
            $aliases   = self::aliases($result->name, $idn);
            $extension = self::matching($parser, 'dext:name', $extensions, $aliases);
            $homoglyph = self::matching($parser, 'homoglyph:name', $homoglyphs, $aliases);

            $statuses = [];
            foreach ($extension !== null ? EuridXml::elements($parser, 'dext:status', $extension) : [] as $status) {
                $value = DomainStatus::tryFrom($status->getAttribute('s'));
                if ($value !== null) {
                    $statuses[] = $value;
                }
            }

            $results[] = new EuridDomainAvailability(
                name:          $result->name,
                available:     $result->available,
                reason:        $result->reason,
                availableDate: $extension !== null
                    ? $parser->optionalDate('dext:availableDate', 'domain-ext:availableDate', $extension)
                    : null,
                statuses:      $statuses,
                blockedBy:     $homoglyph !== null
                    ? EuridXml::texts($parser, 'homoglyph:blockedBy', $homoglyph)
                    : [],
                idn:           $idn,
            );
        }

        return new self(ResponseMeta::fromXmlParser($parser), $results);
    }

    /**
     * @return list<string>
     */
    private static function aliases(string $name, ?EuridIdnName $idn): array
    {
        return $idn !== null ? [$name, $idn->ace, $idn->unicode] : [$name];
    }

    /**
     * @param list<\DOMElement> $nodes
     * @param list<string>      $aliases
     */
    private static function matching(XmlParser $parser, string $nameQuery, array $nodes, array $aliases): ?\DOMElement
    {
        foreach ($nodes as $node) {
            $name = $parser->optionalText($nameQuery, $node) ?? '';
            foreach ($aliases as $alias) {
                if (self::same($name, $alias)) {
                    return $node;
                }
            }
        }

        return null;
    }

    private static function same(string $a, string $b): bool
    {
        return mb_strtolower($a) === mb_strtolower($b);
    }
}
