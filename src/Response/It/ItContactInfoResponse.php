<?php

declare(strict_types=1);

namespace Eppresso\Response\It;

use Eppresso\Enum\It\EntityType;
use Eppresso\Model\Contact;
use Eppresso\Model\It\ItContact;
use Eppresso\Model\It\ItRegistrantData;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\Contact\ContactInfoResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * Response from a contact:info command for Registro.it (.it) contacts.
 *
 * Extends the RFC ContactInfoResponse by parsing the extcon:infData extension
 * block that is always present in .it contact:info responses.
 */
readonly class ItContactInfoResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public ItContact $contact,
    ) {
        parent::__construct($meta);
    }

    /**
     * Parses the XML response into an ItContactInfoResponse.
     *
     * Extracts both the RFC contact data (via ContactInfoResponse) and the
     * .it-specific extcon:infData extension data.
     *
     * @throws \Eppresso\Exception\EppParseException If the XML is malformed.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $extInfo = null;
        $nodes   = $parser->getXPath()->query('//epp:response/epp:extension/extcon:infData');
        if ($nodes !== false && $nodes->item(0) instanceof \DOMElement) {
            $extInfo = $nodes->item(0);
        }

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            contact: self::itContactFrom(
                $parser,
                ContactInfoResponse::contactFrom(
                    $parser,
                    $parser->getResDataElement('infData', RfcNamespaces::CONTACT),
                ),
                $extInfo,
            ),
        );
    }

    /**
     * Adds the .it data to a parsed contact. $extInfo is an element of type
     * extcon:allOptionalContactType: <extcon:infData>, or <extdom:extInfo> in the infContacts
     * data of a domain:info.
     *
     * @internal
     */
    public static function itContactFrom(XmlParser $parser, Contact $base, ?\DOMElement $extInfo): ItContact
    {
        $consentForPublishing = false;
        $registrant           = null;

        if ($extInfo !== null) {
            $xpath = $parser->getXPath();

            $consent = self::extTextOrNull($xpath, 'extcon:consentForPublishing', $extInfo);
            if ($consent !== null) {
                $consentForPublishing = in_array(strtolower($consent), ['true', '1'], true);
            }

            $regNodes = $xpath->query('extcon:registrant', $extInfo);
            $regNode  = $regNodes !== false ? $regNodes->item(0) : null;
            if ($regNode instanceof \DOMElement) {
                $nationalityCode = self::extText($xpath, 'extcon:nationalityCode', $regNode);
                $entityType      = EntityType::tryFrom((int) self::extText($xpath, 'extcon:entityType', $regNode));
                $regCode         = self::extText($xpath, 'extcon:regCode', $regNode);

                if ($entityType !== null && $nationalityCode !== '' && $regCode !== '') {
                    $registrant = new ItRegistrantData(
                        nationalityCode: $nationalityCode,
                        entityType:      $entityType,
                        regCode:         $regCode,
                        schoolCode:      self::extTextOrNull($xpath, 'extcon:schoolCode', $regNode),
                    );
                }
            }
        }

        return new ItContact(
            base:                 $base,
            consentForPublishing: $consentForPublishing,
            registrant:           $registrant,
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

    private static function extTextOrNull(\DOMXPath $xpath, string $query, \DOMElement $ctx): ?string
    {
        $text = self::extText($xpath, $query, $ctx);
        return $text !== '' ? $text : null;
    }
}
