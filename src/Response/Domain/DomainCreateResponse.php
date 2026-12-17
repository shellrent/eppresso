<?php

declare(strict_types=1);

namespace Eppresso\Response\Domain;

use Eppresso\Exception\EppParseException;
use Eppresso\Model\Fee\FeeTransactionData;
use Eppresso\Model\Launch\LaunchApplication;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\LaunchXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from a domain:create command (RFC 5731 §3.2.1).
 *
 * exDate is optional in <domain:creData>: it is null when the server does not return it,
 * e.g. for a pending create during a launch phase.
 */
readonly class DomainCreateResponse extends AbstractResponse
{
    /**
     * @param FeeTransactionData|null $fee The fee charged (RFC 8748).
     * @param LaunchApplication|null $launch The application created in a launch phase (RFC 8334).
     */
    public function __construct(
        ResponseMeta $meta,
        public string $name,
        public \DateTimeImmutable $crDate,
        public ?\DateTimeImmutable $exDate,
        public ?FeeTransactionData $fee = null,
        public ?LaunchApplication $launch = null,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws EppParseException If <domain:creData> lacks the name or crDate, or a date is invalid.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $base = '//epp:response/epp:resData/domain:creData';

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            name:   $parser->requiredText($base . '/domain:name', 'domain:name'),
            crDate: $parser->requiredDate($base . '/domain:crDate', 'domain:crDate'),
            exDate: $parser->optionalDate($base . '/domain:exDate', 'domain:exDate'),
            fee: FeeXml::parseTransaction($parser, 'creData'),
            launch: LaunchXml::parseCreate($parser),
        );
    }
}
