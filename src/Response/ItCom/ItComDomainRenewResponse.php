<?php

declare(strict_types=1);

namespace Eppresso\Response\ItCom;

use Eppresso\Model\Fee\FeeTransactionData;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\Domain\DomainRenewResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\XmlParser;

readonly class ItComDomainRenewResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public string $name,
        public ?\DateTimeImmutable $exDate,
        public ?FeeTransactionData $fee,
    ) {
        parent::__construct($meta);
    }

    public static function fromXmlParser(XmlParser $parser): self
    {
        $base = DomainRenewResponse::fromXmlParser($parser);

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            name:   $base->name,
            exDate: $base->exDate,
            fee:    FeeXml::parseTransaction($parser, 'renData'),
        );
    }
}
