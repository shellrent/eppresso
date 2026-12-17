<?php

declare(strict_types=1);

namespace Eppresso\Response\Domain;

use Eppresso\Exception\EppParseException;
use Eppresso\Model\Fee\FeeTransactionData;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from a domain:renew command (RFC 5731 §3.2.3).
 *
 * exDate is optional in <domain:renData>: it is null when the server does not return it.
 */
readonly class DomainRenewResponse extends AbstractResponse
{
    /**
     * @param FeeTransactionData|null $fee The fee charged (RFC 8748).
     */
    public function __construct(
        ResponseMeta $meta,
        public string $name,
        public ?\DateTimeImmutable $exDate,
        public ?FeeTransactionData $fee = null,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws EppParseException If <domain:renData> lacks the name, or exDate is invalid.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $base = '//epp:response/epp:resData/domain:renData';

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            name:   $parser->requiredText($base . '/domain:name', 'domain:name'),
            exDate: $parser->optionalDate($base . '/domain:exDate', 'domain:exDate'),
            fee: FeeXml::parseTransaction($parser, 'renData'),
        );
    }
}
