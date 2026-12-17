<?php

declare(strict_types=1);

namespace Eppresso\Response\Contact;

use Eppresso\Enum\TransferStatus;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\TransferXml;
use Eppresso\Xml\XmlParser;

/**
 * Response to a contact:transfer (RFC 5733 §3.1.3, §3.2.4).
 */
readonly class ContactTransferResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public string $id,
        public TransferStatus $trStatus,
        public string $reID,
        public \DateTimeImmutable $reDate,
        public ?string $acID,
        public ?\DateTimeImmutable $acDate,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws \Eppresso\Exception\EppParseException If <contact:trnData> is missing or invalid.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $data = $parser->getResDataElement('trnData', RfcNamespaces::CONTACT);
        if ($data === null) {
            throw $parser->fieldException('Missing required field contact:trnData', 'contact:trnData');
        }

        $transfer = TransferXml::transfer($parser, $data);

        return new self(
            meta:     ResponseMeta::fromXmlParser($parser),
            id:       $transfer->id,
            trStatus: $transfer->trStatus,
            reID:     $transfer->reID,
            reDate:   $transfer->reDate,
            acID:     $transfer->acID,
            acDate:   $transfer->acDate,
        );
    }
}
