<?php

declare(strict_types=1);

namespace Eppresso\Response\Host;

use Eppresso\Model\HostAvailability;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\XmlParser;

/**
 * Response from a host:check command (RFC 5732 §3.1.1).
 *
 * @see HostAvailability
 */
readonly class HostCheckResponse extends AbstractResponse
{
    /**
     * @param array<HostAvailability> $results Per-host availability results.
     */
    public function __construct(
        ResponseMeta $meta,
        public array $results,
    ) {
        parent::__construct($meta);
    }

    public static function fromXmlParser(XmlParser $parser): self
    {
        $xpath   = $parser->getXPath();
        $results = [];

        $cdList = $xpath->query('//epp:response/epp:resData/host:chkData/host:cd');
        if ($cdList !== false) {
            foreach ($cdList as $cd) {
                if (!$cd instanceof \DOMElement) {
                    continue;
                }

                $nameNodes = $xpath->query('host:name', $cd);
                $nameEl    = ($nameNodes !== false) ? $nameNodes->item(0) : null;
                if (!$nameEl instanceof \DOMElement) {
                    continue;
                }

                $name  = trim($nameEl->textContent);
                $avail = in_array($nameEl->getAttribute('avail'), ['1', 'true'], true);

                $reasonNodes = $xpath->query('host:reason', $cd);
                $reasonEl    = ($reasonNodes !== false) ? $reasonNodes->item(0) : null;
                $reason      = ($reasonEl instanceof \DOMElement) ? trim($reasonEl->textContent) : null;

                $results[] = new HostAvailability(
                    name:      $name,
                    available: $avail,
                    reason:    ($reason !== '' && $reason !== null) ? $reason : null,
                );
            }
        }

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            results: $results,
        );
    }
}
