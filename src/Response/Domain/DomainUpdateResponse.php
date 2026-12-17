<?php

declare(strict_types=1);

namespace Eppresso\Response\Domain;

use Eppresso\Enum\RgpStatus;
use Eppresso\Model\Fee\FeeTransactionData;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\RgpXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from a domain:update command (RFC 5731 §3.2.5).
 *
 * An update response contains no <resData>; only the result code and transaction IDs.
 */
readonly class DomainUpdateResponse extends AbstractResponse
{
    /**
     * @param FeeTransactionData|null $fee The fee charged (RFC 8748), e.g. for a restore.
     * @param list<RgpStatus> $rgpStatuses list<RgpStatus>: the grace period statuses of a restore (RFC 3915).
     */
    public function __construct(
        ResponseMeta $meta,
        public ?FeeTransactionData $fee = null,
        public array $rgpStatuses = [],
    ) {
        parent::__construct($meta);
    }

    public static function fromXmlParser(XmlParser $parser): self
    {
        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            fee: FeeXml::parseTransaction($parser, 'updData'),
            rgpStatuses: RgpXml::parseStatuses($parser, 'upData'),
        );
    }
}
