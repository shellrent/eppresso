<?php

declare(strict_types=1);

namespace Eppresso\Response\ItCom;

use Eppresso\Enum\TransferStatus;
use Eppresso\Model\Fee\FeeTransactionData;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\Domain\DomainTransferResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\XmlParser;

readonly class ItComDomainTransferResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public string $name,
        public TransferStatus $trStatus,
        public string $reID,
        public \DateTimeImmutable $reDate,
        public string $acID,
        public \DateTimeImmutable $acDate,
        public ?\DateTimeImmutable $exDate,
        public ?FeeTransactionData $fee,
    ) {
        parent::__construct($meta);
    }

    public static function fromXmlParser(XmlParser $parser): self
    {
        $base = DomainTransferResponse::fromXmlParser($parser);

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            name:     $base->name,
            trStatus: $base->trStatus,
            reID:     $base->reID,
            reDate:   $base->reDate,
            acID:     $base->acID,
            acDate:   $base->acDate,
            exDate:   $base->exDate,
            fee:      FeeXml::parseTransaction($parser, 'trnData'),
        );
    }
}
