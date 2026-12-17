<?php

declare(strict_types=1);

namespace Eppresso\Response\ItCom;

use Eppresso\Model\Fee\FeeTransactionData;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\Domain\DomainDeleteResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\XmlParser;

readonly class ItComDomainDeleteResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public ?FeeTransactionData $fee,
    ) {
        parent::__construct($meta);
    }

    public static function fromXmlParser(XmlParser $parser): self
    {
        $base = DomainDeleteResponse::fromXmlParser($parser);

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            fee:        FeeXml::parseTransaction($parser, 'delData'),
        );
    }
}
