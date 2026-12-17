<?php

declare(strict_types=1);

namespace Eppresso\Response\Domain;

use Eppresso\Enum\ContactType;
use Eppresso\Enum\DomainStatus;
use Eppresso\Enum\HostAddressType;
use Eppresso\Enum\RgpStatus;
use Eppresso\Model\ContactReference;
use Eppresso\Model\Domain;
use Eppresso\Model\HostAddress;
use Eppresso\Model\Launch\LaunchInfoData;
use Eppresso\Model\Nameserver;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\LaunchXml;
use Eppresso\Xml\RgpXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from a domain:info command (RFC 5731 §3.1.2).
 */
readonly class DomainInfoResponse extends AbstractResponse
{
    /**
     * @param list<RgpStatus> $rgpStatuses The grace period statuses of <rgp:infData> (RFC 3915), e.g.
     *                                     redemptionPeriod: the domain can be restored.
     * @param LaunchInfoData|null $launch The launch application data (RFC 8334), with a launch info.
     */
    public function __construct(
        ResponseMeta $meta,
        public Domain $domain,
        public array $rgpStatuses = [],
        public ?LaunchInfoData $launch = null,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws \Eppresso\Exception\EppParseException If an RGP status is not one of RFC 3915.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $xpath = $parser->getXPath();
        $base  = '//epp:response/epp:resData/domain:infData';

        $name = self::text($xpath, $base . '/domain:name');
        $roid = self::text($xpath, $base . '/domain:roid');

        // statuses
        $statuses    = [];
        $statusNodes = $xpath->query($base . '/domain:status');
        if ($statusNodes !== false) {
            foreach ($statusNodes as $node) {
                if (!$node instanceof \DOMElement) {
                    continue;
                }
                $status = DomainStatus::tryFrom($node->getAttribute('s'));
                if ($status !== null) {
                    $statuses[] = $status;
                }
            }
        }

        $registrant = self::textOrNull($xpath, $base . '/domain:registrant');

        // contacts
        $contacts     = [];
        $contactNodes = $xpath->query($base . '/domain:contact');
        if ($contactNodes !== false) {
            foreach ($contactNodes as $node) {
                if (!$node instanceof \DOMElement) {
                    continue;
                }
                $type = ContactType::tryFrom($node->getAttribute('type'));
                if ($type !== null) {
                    $contacts[] = new ContactReference(id: trim($node->textContent), type: $type);
                }
            }
        }

        $nsNodes     = $xpath->query($base . '/domain:ns');
        $nsElement   = $nsNodes !== false ? $nsNodes->item(0) : null;
        $nameservers = $nsElement instanceof \DOMElement ? self::nameserversFrom($parser, $nsElement) : [];

        // subordinate hosts
        $subordinateHosts = [];
        $hostNodes        = $xpath->query($base . '/domain:host');
        if ($hostNodes !== false) {
            foreach ($hostNodes as $node) {
                if ($node instanceof \DOMElement) {
                    $subordinateHosts[] = trim($node->textContent);
                }
            }
        }

        $clID     = self::text($xpath, $base . '/domain:clID');
        $crID     = self::textOrNull($xpath, $base . '/domain:crID');
        $crDate   = self::parseDate(self::textOrNull($xpath, $base . '/domain:crDate'));
        $upID     = self::textOrNull($xpath, $base . '/domain:upID');
        $upDate   = self::parseDate(self::textOrNull($xpath, $base . '/domain:upDate'));
        $exDate   = self::parseDate(self::textOrNull($xpath, $base . '/domain:exDate'));
        $trDate   = self::parseDate(self::textOrNull($xpath, $base . '/domain:trDate'));
        $authInfo = self::textOrNull($xpath, $base . '/domain:authInfo/domain:pw');

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            domain: new Domain(
                name:             $name,
                roid:             $roid,
                statuses:         $statuses,
                registrant:       $registrant,
                contacts:         $contacts,
                nameservers:      $nameservers,
                subordinateHosts: $subordinateHosts,
                clID:             $clID,
                crID:             $crID,
                crDate:           $crDate,
                upID:             $upID,
                upDate:           $upDate,
                exDate:           $exDate,
                trDate:           $trDate,
                authInfo:         $authInfo,
            ),
            rgpStatuses: RgpXml::parseStatuses($parser, 'infData'),
            launch: LaunchXml::parseInfo($parser),
        );
    }

    /**
     * Parses the name servers of an element of type domain:nsType (<domain:ns>, or the
     * Registro.it <extdom:nsToValidate>), in either hostObj or hostAttr form.
     *
     * @internal
     * @return list<Nameserver>
     * @throws \Eppresso\Exception\EppParseException If a hostAddr has an unknown ip attribute.
     */
    public static function nameserversFrom(XmlParser $parser, \DOMElement $ns): array
    {
        $xpath = $parser->getXPath();

        $nameservers = [];
        $nsObjNodes  = $xpath->query('domain:hostObj', $ns);
        if ($nsObjNodes !== false) {
            foreach ($nsObjNodes as $node) {
                if ($node instanceof \DOMElement) {
                    $nameservers[] = new Nameserver(hostName: trim($node->textContent));
                }
            }
        }

        $nsAttrNodes = $xpath->query('domain:hostAttr', $ns);
        if ($nsAttrNodes !== false) {
            foreach ($nsAttrNodes as $node) {
                if (!$node instanceof \DOMElement) {
                    continue;
                }
                $hostName  = self::text($xpath, 'domain:hostName', $node);
                $addresses = [];
                $addrNodes = $xpath->query('domain:hostAddr', $node);
                if ($addrNodes !== false) {
                    foreach ($addrNodes as $addrNode) {
                        if (!$addrNode instanceof \DOMElement) {
                            continue;
                        }
                        $ip          = $addrNode->getAttribute('ip') ?: 'v4';
                        $addresses[] = new HostAddress(
                            address: trim($addrNode->textContent),
                            type:    $parser->parseEnum(HostAddressType::class, $ip, 'domain:hostAddr@ip'),
                        );
                    }
                }
                $nameservers[] = new Nameserver(hostName: $hostName, addresses: $addresses);
            }
        }

        return $nameservers;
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
