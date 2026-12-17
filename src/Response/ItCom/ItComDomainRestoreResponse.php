<?php

declare(strict_types=1);

namespace Eppresso\Response\ItCom;

use Eppresso\Enum\RgpStatus;
use Eppresso\Model\Fee\FeeTransactionData;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\RgpXml;
use Eppresso\Xml\XmlParser;

/**
 * .it.com restore response (§18): the RGP statuses of <rgp:upData> and the fee charged.
 */
readonly class ItComDomainRestoreResponse extends AbstractResponse
{
    /**
     * @param list<RgpStatus> $rgpStatuses E.g. pendingRestore after an accepted request.
     */
    public function __construct(
        ResponseMeta $meta,
        public array $rgpStatuses,
        public ?FeeTransactionData $fee,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws \Eppresso\Exception\EppParseException
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        return new self(
            meta:        ResponseMeta::fromXmlParser($parser),
            rgpStatuses: RgpXml::parseStatuses($parser, 'upData'),
            fee:         FeeXml::parseTransaction($parser, 'updData'),
        );
    }
}
