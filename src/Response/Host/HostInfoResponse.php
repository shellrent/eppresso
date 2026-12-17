<?php

declare(strict_types=1);

namespace Eppresso\Response\Host;

use Eppresso\Enum\HostAddressType;
use Eppresso\Enum\HostStatus;
use Eppresso\Model\Host;
use Eppresso\Model\HostAddress;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\XmlParser;

/**
 * Response from a host:info command (RFC 5732 §3.1.2).
 */
readonly class HostInfoResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public Host $host,
    ) {
        parent::__construct($meta);
    }

    public static function fromXmlParser(XmlParser $parser): self
    {
        $xpath = $parser->getXPath();
        $base  = '//epp:response/epp:resData/host:infData';

        $name = self::text($xpath, $base . '/host:name');
        $roid = self::text($xpath, $base . '/host:roid');

        // statuses
        $statuses    = [];
        $statusNodes = $xpath->query($base . '/host:status');
        if ($statusNodes !== false) {
            foreach ($statusNodes as $node) {
                if (!$node instanceof \DOMElement) {
                    continue;
                }
                $status = HostStatus::tryFrom($node->getAttribute('s'));
                if ($status !== null) {
                    $statuses[] = $status;
                }
            }
        }

        // IP addresses
        $addresses = [];
        $addrNodes = $xpath->query($base . '/host:addr');
        if ($addrNodes !== false) {
            foreach ($addrNodes as $node) {
                if (!$node instanceof \DOMElement) {
                    continue;
                }
                $ip          = $node->getAttribute('ip') ?: 'v4';
                $addresses[] = new HostAddress(
                    address: trim($node->textContent),
                    type:    $parser->parseEnum(HostAddressType::class, $ip, 'host:addr@ip'),
                );
            }
        }

        $clID   = self::text($xpath, $base . '/host:clID');
        $crID   = self::textOrNull($xpath, $base . '/host:crID');
        $crDate = self::parseDate(self::textOrNull($xpath, $base . '/host:crDate'));
        $upID   = self::textOrNull($xpath, $base . '/host:upID');
        $upDate = self::parseDate(self::textOrNull($xpath, $base . '/host:upDate'));
        $trDate = self::parseDate(self::textOrNull($xpath, $base . '/host:trDate'));

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            host: new Host(
                name:      $name,
                roid:      $roid,
                statuses:  $statuses,
                addresses: $addresses,
                clID:      $clID,
                crID:      $crID,
                crDate:    $crDate,
                upID:      $upID,
                upDate:    $upDate,
                trDate:    $trDate,
            ),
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
