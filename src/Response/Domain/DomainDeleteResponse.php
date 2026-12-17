<?php

declare(strict_types=1);

namespace Eppresso\Response\Domain;

use Eppresso\Model\Fee\FeeTransactionData;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from a domain:delete command (RFC 5731 §3.2.2).
 *
 * A delete response contains no <resData>; only the result code and transaction IDs.
 * Both 1000 (immediate) and 1001 (pending) are considered successful.
 */
readonly class DomainDeleteResponse extends AbstractResponse
{
    /**
     * @param FeeTransactionData|null $fee The fee or credit of the delete (RFC 8748).
     */
    public function __construct(
        ResponseMeta $meta,
        public ?FeeTransactionData $fee = null,
    ) {
        parent::__construct($meta);
    }

    public static function fromXmlParser(XmlParser $parser): self
    {
        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            fee: FeeXml::parseTransaction($parser, 'delData'),
        );
    }
}
