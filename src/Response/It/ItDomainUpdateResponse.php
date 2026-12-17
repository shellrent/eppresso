<?php

declare(strict_types=1);

namespace Eppresso\Response\It;

use Eppresso\Model\It\ItDomainStatus;
use Eppresso\Response\Domain\DomainUpdateResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\It\ItPollMessageParser;
use Eppresso\Xml\XmlParser;

/**
 * Response from a Registro.it domain:update (Technical Guidelines v4.0, §3.2.2.3).
 *
 * When the update changes the status of the domain, the registry reports the new status in
 * extdom:chgStatusMsgData: $targetStatus is "pendingUpdate" after a change of name servers,
 * "inactive/clientHold" after adding clientHold, and so on; it is null otherwise.
 */
readonly class ItDomainUpdateResponse extends DomainUpdateResponse
{
    public function __construct(
        ResponseMeta $meta,
        public ?ItDomainStatus $targetStatus = null,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws \Eppresso\Exception\EppParseException If the XML is malformed.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $nodes  = $parser->getXPath()->query(
            '//epp:response/epp:extension/extdom:chgStatusMsgData/extdom:targetStatus',
        );
        $target = $nodes !== false ? $nodes->item(0) : null;

        return new self(
            meta:         ResponseMeta::fromXmlParser($parser),
            targetStatus: $target instanceof \DOMElement ? ItPollMessageParser::targetStatus($parser, $target) : null,
        );
    }
}
