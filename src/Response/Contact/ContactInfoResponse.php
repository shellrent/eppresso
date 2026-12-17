<?php

declare(strict_types=1);

namespace Eppresso\Response\Contact;

use Eppresso\Enum\ContactStatus;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Model\Contact;
use Eppresso\Model\Disclose;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * Response from a contact:info command (RFC 5733 §3.1.2).
 */
readonly class ContactInfoResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public Contact $contact,
    ) {
        parent::__construct($meta);
    }

    public static function fromXmlParser(XmlParser $parser): self
    {
        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            contact: self::contactFrom($parser, $parser->getResDataElement('infData', RfcNamespaces::CONTACT)),
        );
    }

    /**
     * Parses a contact from an element of type contact:infDataType: <contact:infData>, or a
     * registry element with the same content (e.g. the Registro.it <extdom:infContact>).
     *
     * @internal
     */
    public static function contactFrom(XmlParser $parser, ?\DOMElement $infData): Contact
    {
        $xpath = $parser->getXPath();

        $id   = self::text($xpath, 'contact:id', $infData);
        $roid = self::text($xpath, 'contact:roid', $infData);

        // statuses
        $statuses    = [];
        $statusNodes = $xpath->query('contact:status', $infData);
        if ($statusNodes !== false) {
            foreach ($statusNodes as $node) {
                if (!$node instanceof \DOMElement) {
                    continue;
                }
                $status = ContactStatus::tryFrom($node->getAttribute('s'));
                if ($status !== null) {
                    $statuses[] = $status;
                }
            }
        }

        // postalInfo blocks
        $postalInfoList = [];
        $piNodes        = $xpath->query('contact:postalInfo', $infData);
        if ($piNodes !== false) {
            foreach ($piNodes as $piNode) {
                if (!$piNode instanceof \DOMElement) {
                    continue;
                }
                $type = PostalInfoType::tryFrom($piNode->getAttribute('type')) ?? PostalInfoType::Int;
                $name = self::text($xpath, 'contact:name', $piNode);
                $org  = self::textOrNull($xpath, 'contact:org', $piNode);

                $streets = [];
                $city    = '';
                $sp      = null;
                $pc      = null;
                $cc      = '';

                $addrNodes = $xpath->query('contact:addr', $piNode);
                $addrNode  = ($addrNodes !== false) ? $addrNodes->item(0) : null;
                if ($addrNode instanceof \DOMElement) {
                    $streetNodes = $xpath->query('contact:street', $addrNode);
                    if ($streetNodes !== false) {
                        foreach ($streetNodes as $street) {
                            if ($street instanceof \DOMElement) {
                                $streets[] = trim($street->textContent);
                            }
                        }
                    }
                    $city = self::text($xpath, 'contact:city', $addrNode);
                    $sp   = self::textOrNull($xpath, 'contact:sp', $addrNode);
                    $pc   = self::textOrNull($xpath, 'contact:pc', $addrNode);
                    $cc   = self::text($xpath, 'contact:cc', $addrNode);
                }

                $postalInfoList[] = new PostalInfo(
                    type: $type,
                    name: $name,
                    org:  $org,
                    addr: new Address(street: $streets, city: $city, sp: $sp, pc: $pc, cc: $cc),
                );
            }
        }

        // voice / fax
        $voice = self::parsePhone($xpath, 'contact:voice', $infData);
        $fax   = self::parsePhone($xpath, 'contact:fax', $infData);

        $email  = self::text($xpath, 'contact:email', $infData);
        $clID   = self::text($xpath, 'contact:clID', $infData);
        $crID   = self::textOrNull($xpath, 'contact:crID', $infData);
        $crDate = self::parseDate(self::textOrNull($xpath, 'contact:crDate', $infData));
        $upID   = self::textOrNull($xpath, 'contact:upID', $infData);
        $upDate = self::parseDate(self::textOrNull($xpath, 'contact:upDate', $infData));
        $trDate = self::parseDate(self::textOrNull($xpath, 'contact:trDate', $infData));
        $authInfoPw = self::textOrNull($xpath, 'contact:authInfo/contact:pw', $infData);

        // disclose
        $disclose    = null;
        $discNodes   = $xpath->query('contact:disclose', $infData);
        $discloseNode = ($discNodes !== false) ? $discNodes->item(0) : null;
        if ($discloseNode instanceof \DOMElement) {
            $flag     = in_array($discloseNode->getAttribute('flag'), ['1', 'true'], true);
            $disclose = new Disclose(
                flag:    $flag,
                nameInt: self::hasChild($xpath, 'contact:name[@type="int"]', $discloseNode),
                nameLoc: self::hasChild($xpath, 'contact:name[@type="loc"]', $discloseNode),
                orgInt:  self::hasChild($xpath, 'contact:org[@type="int"]', $discloseNode),
                orgLoc:  self::hasChild($xpath, 'contact:org[@type="loc"]', $discloseNode),
                addrInt: self::hasChild($xpath, 'contact:addr[@type="int"]', $discloseNode),
                addrLoc: self::hasChild($xpath, 'contact:addr[@type="loc"]', $discloseNode),
                voice:   self::hasChild($xpath, 'contact:voice', $discloseNode),
                fax:     self::hasChild($xpath, 'contact:fax', $discloseNode),
                email:   self::hasChild($xpath, 'contact:email', $discloseNode),
            );
        }

        return new Contact(
            id:         $id,
            roid:       $roid,
            statuses:   $statuses,
            postalInfo: $postalInfoList,
            voice:      $voice,
            fax:        $fax,
            email:      $email,
            clID:       $clID,
            crID:       $crID,
            crDate:     $crDate,
            upID:       $upID,
            upDate:     $upDate,
            trDate:     $trDate,
            authInfo:   $authInfoPw,
            disclose:   $disclose,
        );
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private static function text(\DOMXPath $xpath, string $query, ?\DOMElement $ctx = null): string
    {
        $nodeList = $ctx !== null ? $xpath->query($query, $ctx) : $xpath->query($query);
        if ($nodeList === false) {
            return '';
        }
        $node = $nodeList->item(0);
        return $node instanceof \DOMElement ? trim($node->textContent) : '';
    }

    private static function textOrNull(\DOMXPath $xpath, string $query, ?\DOMElement $ctx = null): ?string
    {
        $text = self::text($xpath, $query, $ctx);
        return $text !== '' ? $text : null;
    }

    private static function hasChild(\DOMXPath $xpath, string $query, \DOMElement $ctx): bool
    {
        $nodes = $xpath->query($query, $ctx);
        return $nodes !== false && $nodes->length > 0;
    }

    private static function parsePhone(\DOMXPath $xpath, string $query, ?\DOMElement $ctx): ?Phone
    {
        $nodeList = $xpath->query($query, $ctx);
        if ($nodeList === false) {
            return null;
        }
        $node = $nodeList->item(0);
        if (!$node instanceof \DOMElement) {
            return null;
        }
        $number = trim($node->textContent);
        if ($number === '') {
            return null;
        }
        $ext = $node->getAttribute('x') ?: null;
        return new Phone(number: $number, ext: $ext);
    }

    private static function parseDate(?string $text): ?\DateTimeImmutable
    {
        if ($text === null || $text === '') {
            return null;
        }
        try {
            return new \DateTimeImmutable($text);
        } catch (\Exception) {
            return null;
        }
    }
}
