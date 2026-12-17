<?php

declare(strict_types=1);

namespace Eppresso\Response\Domain;

use Eppresso\Enum\TransferStatus;
use Eppresso\Exception\EppParseException;
use Eppresso\Model\Fee\FeeTransactionData;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from a domain:transfer command (RFC 5731 §3.2.4).
 *
 * Every field of <domain:trnData> is mandatory except exDate: a response without <resData>
 * throws EppParseException, whose commandSucceeded() tells that the server accepted the
 * command. EURid transfers use EuridDomainTransferResponse, where domain:trnData is optional.
 */
readonly class DomainTransferResponse extends AbstractResponse
{
    /**
     * @param FeeTransactionData|null $fee The fee of the transfer (RFC 8748).
     */
    public function __construct(
        ResponseMeta $meta,
        public string $name,
        public TransferStatus $trStatus,
        public string $reID,
        public \DateTimeImmutable $reDate,
        public string $acID,
        public \DateTimeImmutable $acDate,
        public ?\DateTimeImmutable $exDate,
        public ?FeeTransactionData $fee = null,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws EppParseException If a mandatory field of <domain:trnData> is missing or invalid.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $base = '//epp:response/epp:resData/domain:trnData';

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            name:     $parser->requiredText($base . '/domain:name', 'domain:name'),
            trStatus: $parser->parseEnum(
                TransferStatus::class,
                $parser->requiredText($base . '/domain:trStatus', 'domain:trStatus'),
                'domain:trStatus',
            ),
            reID:     $parser->requiredText($base . '/domain:reID', 'domain:reID'),
            reDate:   $parser->requiredDate($base . '/domain:reDate', 'domain:reDate'),
            acID:     $parser->requiredText($base . '/domain:acID', 'domain:acID'),
            acDate:   $parser->requiredDate($base . '/domain:acDate', 'domain:acDate'),
            exDate:   $parser->optionalDate($base . '/domain:exDate', 'domain:exDate'),
            fee: FeeXml::parseTransaction($parser, 'trnData'),
        );
    }
}
