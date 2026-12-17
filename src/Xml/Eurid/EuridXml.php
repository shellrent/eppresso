<?php

declare(strict_types=1);

namespace Eppresso\Xml\Eurid;

use Eppresso\Exception\EppParseException;
use Eppresso\Model\Eurid\EuridIdnName;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * Reads the EURid extensions and objects of a reply: registers their prefixes (dext, cext,
 * authInfo, idn, homoglyph, poll12, registrarFinance, registrarHitPoints, registrationLimit,
 * dnsQuality, dnssecEligibility, nsgroup, keygroup) and offers the helpers shared by the EURid
 * responses.
 *
 * @internal
 */
final class EuridXml
{
    public static function registerNamespaces(XmlParser $parser): \DOMXPath
    {
        $xpath = $parser->getXPath();
        $xpath->registerNamespace('dext', EuridNamespaces::DOMAIN_EXT);
        $xpath->registerNamespace('cext', EuridNamespaces::CONTACT_EXT);
        $xpath->registerNamespace('authInfo', EuridNamespaces::AUTH_INFO);
        $xpath->registerNamespace('idn', EuridNamespaces::IDN);
        $xpath->registerNamespace('homoglyph', EuridNamespaces::HOMOGLYPH);
        $xpath->registerNamespace('poll12', EuridNamespaces::POLL);
        $xpath->registerNamespace('registrarFinance', EuridNamespaces::REGISTRAR_FINANCE);
        $xpath->registerNamespace('registrarHitPoints', EuridNamespaces::REGISTRAR_HIT_POINTS);
        $xpath->registerNamespace('registrationLimit', EuridNamespaces::REGISTRATION_LIMIT);
        $xpath->registerNamespace('dnsQuality', EuridNamespaces::DNS_QUALITY);
        $xpath->registerNamespace('dnssecEligibility', EuridNamespaces::DNSSEC_ELIGIBILITY);
        $xpath->registerNamespace('nsgroup', EuridNamespaces::NSGROUP);
        $xpath->registerNamespace('keygroup', EuridNamespaces::KEYGROUP);

        return $xpath;
    }

    /**
     * The first element of $query (absolute, or relative to $context).
     */
    public static function element(XmlParser $parser, string $query, ?\DOMNode $context = null): ?\DOMElement
    {
        $nodes = $context !== null
            ? self::registerNamespaces($parser)->query($query, $context)
            : self::registerNamespaces($parser)->query($query);
        $node  = $nodes !== false ? $nodes->item(0) : null;

        return $node instanceof \DOMElement ? $node : null;
    }

    /**
     * The elements of $query (absolute, or relative to $context).
     *
     * @return list<\DOMElement>
     */
    public static function elements(XmlParser $parser, string $query, ?\DOMNode $context = null): array
    {
        $xpath = self::registerNamespaces($parser);
        $nodes = $context !== null ? $xpath->query($query, $context) : $xpath->query($query);

        $elements = [];
        foreach ($nodes !== false ? $nodes : [] as $node) {
            if ($node instanceof \DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }

    /**
     * The trimmed, non-empty texts of $query under $context.
     *
     * @return list<string>
     */
    public static function texts(XmlParser $parser, string $query, \DOMNode $context): array
    {
        $values = [];
        foreach (self::registerNamespaces($parser)->query($query, $context) ?: [] as $node) {
            $value = $node instanceof \DOMElement ? trim($node->textContent) : '';
            if ($value !== '') {
                $values[] = $value;
            }
        }

        return $values;
    }

    /**
     * An xs:boolean element: true for "true" or "1", false when absent.
     */
    public static function flag(XmlParser $parser, string $query, \DOMNode $context): bool
    {
        return in_array(strtolower($parser->optionalText($query, $context) ?? ''), ['true', '1'], true);
    }

    /**
     * A mandatory integer element; $query is also the field name in the error.
     *
     * @throws EppParseException If the element is missing or not a number.
     */
    public static function requiredInt(XmlParser $parser, string $query, \DOMNode $context): int
    {
        $value = self::optionalInt($parser, $query, $query, $context);
        if ($value === null) {
            throw $parser->fieldException(sprintf('Missing required field %s', $query), $query);
        }

        return $value;
    }

    /**
     * An optional integer element.
     *
     * @throws EppParseException If the element is not a number.
     */
    public static function optionalInt(XmlParser $parser, string $query, string $field, \DOMNode $context): ?int
    {
        $text = $parser->optionalText($query, $context);
        if ($text === null) {
            return null;
        }

        if (preg_match('/^-?\d+$/', $text) !== 1) {
            throw $parser->fieldException(sprintf('Invalid number "%s" for %s', $text, $field), $field, $text);
        }

        return (int) $text;
    }

    /**
     * The idn:mapping name of $name, given in ACE or Unicode form: the mapping also lists the
     * name servers of the domain.
     */
    public static function idnFor(XmlParser $parser, string $name): ?EuridIdnName
    {
        foreach (self::idnNames($parser) as $idn) {
            $forms = [mb_strtolower($idn->ace), mb_strtolower($idn->unicode)];
            if (in_array(mb_strtolower($name), $forms, true)) {
                return $idn;
            }
        }

        return null;
    }

    /**
     * The names of the idn:mapping extension (ACE and Unicode forms).
     *
     * @return list<EuridIdnName>
     * @throws EppParseException If a name lacks one of the two forms.
     */
    public static function idnNames(XmlParser $parser): array
    {
        $names = [];
        $query = '//epp:response/epp:extension/idn:mapping/idn:name';
        foreach (self::registerNamespaces($parser)->query($query) ?: [] as $node) {
            if ($node instanceof \DOMElement) {
                $names[] = new EuridIdnName(
                    ace:     $parser->requiredText('idn:ace', 'idn:ace', $node),
                    unicode: $parser->requiredText('idn:unicode', 'idn:unicode', $node),
                );
            }
        }

        return $names;
    }
}
