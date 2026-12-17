<?php

declare(strict_types=1);

namespace Eppresso\Response\ItCom;

use Eppresso\Model\Fee\FeeTransactionData;
use Eppresso\Model\Launch\LaunchApplication;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\Domain\DomainCreateResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\LaunchXml;
use Eppresso\Xml\XmlParser;

readonly class ItComDomainCreateResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public string $name,
        public \DateTimeImmutable $crDate,
        public ?\DateTimeImmutable $exDate,
        public ?FeeTransactionData $fee,
        public ?LaunchApplication $launch = null,
    ) {
        parent::__construct($meta);
    }

    /**
     * True when the create made an application (1001 with launch:creData, §25), not a domain.
     */
    public function isApplication(): bool
    {
        return $this->launch !== null;
    }

    /**
     * @throws \Eppresso\Exception\EppParseException
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $base = DomainCreateResponse::fromXmlParser($parser);

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            name:   $base->name,
            crDate: $base->crDate,
            exDate: $base->exDate,
            fee:    FeeXml::parseTransaction($parser, 'creData'),
            launch: LaunchXml::parseCreate($parser),
        );
    }
}
