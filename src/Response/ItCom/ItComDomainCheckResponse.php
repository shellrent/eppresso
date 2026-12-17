<?php

declare(strict_types=1);

namespace Eppresso\Response\ItCom;

use Eppresso\Model\DomainAvailability;
use Eppresso\Model\Fee\FeeCheckData;
use Eppresso\Model\Launch\LaunchCheckData;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\Domain\DomainCheckResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\LaunchXml;
use Eppresso\Xml\XmlParser;

/**
 * .it.com domain:check response with the fee-1.0 check data (§5).
 */
readonly class ItComDomainCheckResponse extends AbstractResponse
{
    /**
     * @param array<DomainAvailability> $results
     * @param FeeCheckData|null         $fee     The fee check data, when the command asked for it.
     * @param LaunchCheckData|null      $launch  The claims check data (§25); $results is then empty.
     */
    public function __construct(
        ResponseMeta $meta,
        public array $results,
        public ?FeeCheckData $fee,
        public ?LaunchCheckData $launch = null,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws \Eppresso\Exception\EppParseException
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        return new self(
            meta:    ResponseMeta::fromXmlParser($parser),
            results: DomainCheckResponse::fromXmlParser($parser)->results,
            fee:     FeeXml::parseCheck($parser),
            launch:  LaunchXml::parseCheck($parser),
        );
    }
}
