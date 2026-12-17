<?php

declare(strict_types=1);

namespace Eppresso\Response\Domain;

use Eppresso\Model\DomainAvailability;
use Eppresso\Model\Fee\FeeCheckData;
use Eppresso\Model\Launch\LaunchCheckData;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\LaunchXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from a domain:check command (RFC 5731 §3.1.1).
 *
 * @see DomainAvailability
 */
readonly class DomainCheckResponse extends AbstractResponse
{
    /**
     * @param array<DomainAvailability> $results Per-domain availability results.
     * @param FeeCheckData|null $fee The fee check data (RFC 8748), when the command had a fee check.
     * @param LaunchCheckData|null $launch The claims check data (RFC 8334); results is then empty.
     */
    public function __construct(
        ResponseMeta $meta,
        public array $results,
        public ?FeeCheckData $fee = null,
        public ?LaunchCheckData $launch = null,
    ) {
        parent::__construct($meta);
    }

    public static function fromXmlParser(XmlParser $parser): self
    {
        $xpath   = $parser->getXPath();
        $results = [];

        $cdList = $xpath->query('//epp:response/epp:resData/domain:chkData/domain:cd');
        if ($cdList !== false) {
            foreach ($cdList as $cd) {
                if (!$cd instanceof \DOMElement) {
                    continue;
                }

                $nameNodes = $xpath->query('domain:name', $cd);
                $nameEl    = ($nameNodes !== false) ? $nameNodes->item(0) : null;
                if (!$nameEl instanceof \DOMElement) {
                    continue;
                }

                $name  = trim($nameEl->textContent);
                $avail = in_array($nameEl->getAttribute('avail'), ['1', 'true'], true);

                $reasonNodes = $xpath->query('domain:reason', $cd);
                $reasonEl    = ($reasonNodes !== false) ? $reasonNodes->item(0) : null;
                $reason      = ($reasonEl instanceof \DOMElement) ? trim($reasonEl->textContent) : null;

                $results[] = new DomainAvailability(
                    name:      $name,
                    available: $avail,
                    reason:    ($reason !== '' && $reason !== null) ? $reason : null,
                );
            }
        }

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            results: $results,
            fee: FeeXml::parseCheck($parser),
            launch: LaunchXml::parseCheck($parser),
        );
    }
}
