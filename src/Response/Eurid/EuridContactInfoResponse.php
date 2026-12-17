<?php

declare(strict_types=1);

namespace Eppresso\Response\Eurid;

use Eppresso\Enum\Eurid\EuridContactType;
use Eppresso\Model\Eurid\EuridContact;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\Contact\ContactInfoResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * Response from a contact:info command for EURid (.eu) contacts.
 *
 * Extends the RFC ContactInfoResponse by parsing the contact-ext:infData extension
 * block that is always present in EURid contact:info responses.
 */
readonly class EuridContactInfoResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public EuridContact $contact,
    ) {
        parent::__construct($meta);
    }

    /**
     * Parses the XML response into an EuridContactInfoResponse.
     *
     * @throws \Eppresso\Exception\EppParseException If the XML is malformed, or contact-ext:infData, its type or
     *                                                 its language is missing or invalid.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $rfcResponse = ContactInfoResponse::fromXmlParser($parser);

        $xpath = $parser->getXPath();
        $xpath->registerNamespace('cext', EuridNamespaces::CONTACT_EXT);

        $extNode      = $parser->getExtension();
        $infDataNodes = $extNode !== null ? $xpath->query('cext:infData', $extNode) : false;
        $infData      = $infDataNodes !== false ? $infDataNodes->item(0) : null;
        if (!$infData instanceof \DOMElement) {
            throw $parser->fieldException('Missing required field contact-ext:infData', 'contact-ext:infData');
        }

        // The contact type and the language are mandatory in contact-ext:infData. An unknown type
        // is an error: guessing a role would make the contact unusable or misused.
        $type = $parser->parseEnum(
            EuridContactType::class,
            $parser->requiredText('cext:type', 'contact-ext:type', $infData),
            'contact-ext:type',
        );
        $lang = $parser->requiredText('cext:lang', 'contact-ext:lang', $infData);

        $naturalPersonStr = strtolower(self::extText($xpath, 'cext:naturalPerson', $infData));
        $naturalPerson    = in_array($naturalPersonStr, ['true', '1'], true);

        $vat        = self::extTextOrNull($xpath, 'cext:vat', $infData);
        $whoisEmail = self::extTextOrNull($xpath, 'cext:whoisEmail', $infData);
        $coc        = self::extTextOrNull($xpath, 'cext:countryOfCitizenship', $infData);

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            contact: new EuridContact(
                base:                 $rfcResponse->contact,
                type:                 $type,
                naturalPerson:        $naturalPerson,
                lang:                 $lang,
                vat:                  $vat,
                whoisEmail:           $whoisEmail,
                countryOfCitizenship: $coc,
                hasReservedDomain:      self::extBoolOrNull($xpath, 'cext:hasReservedDomain', $infData),
                hasDomainOnHold:        self::extBoolOrNull($xpath, 'cext:hasDomainOnHold', $infData),
                hasDomainRegistryLock:  self::extBoolOrNull($xpath, 'cext:hasDomainRegistryLock', $infData),
                hasDomainRegistrarLock: self::extBoolOrNull($xpath, 'cext:hasDomainRegistrarLock', $infData),
            ),
        );
    }

    private static function extText(\DOMXPath $xpath, string $query, \DOMElement $ctx): string
    {
        $nodes = $xpath->query($query, $ctx);
        if ($nodes === false || $nodes->length === 0) {
            return '';
        }
        $node = $nodes->item(0);
        return $node instanceof \DOMElement ? trim($node->textContent) : '';
    }

    private static function extBoolOrNull(\DOMXPath $xpath, string $query, \DOMElement $ctx): ?bool
    {
        $text = strtolower(self::extText($xpath, $query, $ctx));

        return $text === '' ? null : in_array($text, ['true', '1'], true);
    }

    private static function extTextOrNull(\DOMXPath $xpath, string $query, \DOMElement $ctx): ?string
    {
        $text = self::extText($xpath, $query, $ctx);
        return $text !== '' ? $text : null;
    }
}
