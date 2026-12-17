<?php

declare(strict_types=1);

namespace Eppresso\Response\Contact;

use Eppresso\Model\ContactAvailability;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\XmlParser;

/**
 * Response from a contact:check command (RFC 5733 §3.1.1).
 *
 * @see ContactAvailability
 */
readonly class ContactCheckResponse extends AbstractResponse
{
    /**
     * @param array<ContactAvailability> $results Per-contact availability results.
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

        $cdList = $xpath->query('//epp:response/epp:resData/contact:chkData/contact:cd');
        if ($cdList !== false) {
            foreach ($cdList as $cd) {
                if (!$cd instanceof \DOMElement) {
                    continue;
                }

                $idNodes = $xpath->query('contact:id', $cd);
                $idEl    = ($idNodes !== false) ? $idNodes->item(0) : null;
                if (!$idEl instanceof \DOMElement) {
                    continue;
                }

                $id    = trim($idEl->textContent);
                $avail = in_array($idEl->getAttribute('avail'), ['1', 'true'], true);

                $reasonNodes = $xpath->query('contact:reason', $cd);
                $reasonEl    = ($reasonNodes !== false) ? $reasonNodes->item(0) : null;
                $reason      = ($reasonEl instanceof \DOMElement) ? trim($reasonEl->textContent) : null;

                $results[] = new ContactAvailability(
                    id:        $id,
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
