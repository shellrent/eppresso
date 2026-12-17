<?php

declare(strict_types=1);

namespace Eppresso\Response\It;

use Eppresso\Model\It\ItContact;
use Eppresso\Model\It\ItDomain;
use Eppresso\Model\It\ItDomainStatus;
use Eppresso\Model\Nameserver;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\Contact\ContactInfoResponse;
use Eppresso\Response\Domain\DomainInfoResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Namespace\ItNamespaces;
use Eppresso\Xml\SecDnsXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from a domain:info command for Registro.it (.it) domains (Technical Guidelines
 * v4.0, §4.2.2).
 *
 * Besides the RFC data it reads the extensions of the response: the grace period statuses
 * (rgp:infData), the Registry own statuses (extdom:infData), the name servers waiting for
 * validation (extdom:infNsToValidateData), the Registrant returned with the infContacts
 * extension (extdom:infContactsData) and the DS records of a signed domain, validated
 * (secDNS:infData) and waiting for validation (extsecDNS:infDsOrKeyToValidateData, §5.9).
 */
readonly class ItDomainInfoResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public ItDomain $domain,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws \Eppresso\Exception\EppParseException If the XML is malformed or a name server has an
     *                                               unknown address type.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $xpath = $parser->getXPath();
        $xpath->registerNamespace('extsecDNS', ItNamespaces::EXTSEC_DNS);
        $ext = '//epp:response/epp:extension/';

        $infData    = self::first($xpath, $ext . 'secDNS:infData');
        $toValidate = self::first($xpath, $ext . 'extsecDNS:infDsOrKeyToValidateData/extsecDNS:dsOrKeysToValidate');

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            domain: new ItDomain(
                base:              DomainInfoResponse::fromXmlParser($parser)->domain,
                status:            self::status($parser),
                nsToValidate:      self::nsToValidate($parser),
                registrantContact: self::registrantContact($parser),
                dsData:            $infData !== null ? SecDnsXml::dsData($parser, $infData) : [],
                dsDataToValidate:  $toValidate !== null ? SecDnsXml::dsData($parser, $toValidate) : [],
                removeAllDsToValidate: self::first(
                    $xpath,
                    $ext . 'extsecDNS:infDsOrKeyToValidateData/extsecDNS:remAll',
                ) !== null,
            ),
        );
    }

    private static function status(XmlParser $parser): ItDomainStatus
    {
        return ItDomainStatus::fromValues(
            self::values($parser, '//epp:response/epp:resData/domain:infData/domain:status'),
            self::values($parser, '//epp:response/epp:extension/rgp:infData/rgp:rgpStatus'),
            self::values($parser, '//epp:response/epp:extension/extdom:infData/extdom:ownStatus'),
        );
    }

    /**
     * The "s" attributes of the elements matched by $query, in document order.
     *
     * @return list<string>
     */
    private static function values(XmlParser $parser, string $query): array
    {
        $values = [];
        foreach ($parser->getXPath()->query($query) ?: [] as $node) {
            if ($node instanceof \DOMElement && $node->getAttribute('s') !== '') {
                $values[] = $node->getAttribute('s');
            }
        }

        return $values;
    }

    /**
     * @return list<Nameserver>
     * @throws \Eppresso\Exception\EppParseException
     */
    private static function nsToValidate(XmlParser $parser): array
    {
        $nameservers = [];
        $query       = '//epp:response/epp:extension/extdom:infNsToValidateData/extdom:nsToValidate';
        foreach ($parser->getXPath()->query($query) ?: [] as $node) {
            if ($node instanceof \DOMElement) {
                $nameservers = [...$nameservers, ...DomainInfoResponse::nameserversFrom($parser, $node)];
            }
        }

        return $nameservers;
    }

    private static function registrantContact(XmlParser $parser): ?ItContact
    {
        $xpath = $parser->getXPath();
        $nodes = $xpath->query('//epp:response/epp:extension/extdom:infContactsData/extdom:registrant');
        $node  = $nodes !== false ? $nodes->item(0) : null;
        if (!$node instanceof \DOMElement) {
            return null;
        }

        return ItContactInfoResponse::itContactFrom(
            $parser,
            ContactInfoResponse::contactFrom($parser, self::child($xpath, 'extdom:infContact', $node)),
            self::child($xpath, 'extdom:extInfo', $node),
        );
    }

    private static function first(\DOMXPath $xpath, string $query): ?\DOMElement
    {
        $nodes = $xpath->query($query);
        $node  = $nodes !== false ? $nodes->item(0) : null;

        return $node instanceof \DOMElement ? $node : null;
    }

    private static function child(\DOMXPath $xpath, string $query, \DOMElement $context): ?\DOMElement
    {
        $nodes = $xpath->query($query, $context);
        $node  = $nodes !== false ? $nodes->item(0) : null;

        return $node instanceof \DOMElement ? $node : null;
    }
}
