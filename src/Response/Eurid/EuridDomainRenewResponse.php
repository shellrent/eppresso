<?php

declare(strict_types=1);

namespace Eppresso\Response\Eurid;

use Eppresso\Exception\EppParseException;
use Eppresso\Response\Domain\DomainRenewResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Eurid\EuridXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from an EURid domain:renew (Registration Guidelines Part 2, June 2026, §6.6.3): when
 * the new expiry date falls after a scheduled deletion, EURid cancels the deletion and says so
 * with domain-ext:renData/removedDeletionDate.
 */
readonly class EuridDomainRenewResponse extends DomainRenewResponse
{
    public function __construct(
        ResponseMeta $meta,
        string $name,
        ?\DateTimeImmutable $exDate,
        public bool $deletionDateRemoved = false,
    ) {
        parent::__construct($meta, $name, $exDate);
    }

    /**
     * @throws EppParseException If domain:renData is missing or invalid.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $rfc = DomainRenewResponse::fromXmlParser($parser);

        return new self(
            meta:                ResponseMeta::fromXmlParser($parser),
            name:                $rfc->name,
            exDate:              $rfc->exDate,
            deletionDateRemoved: EuridXml::element(
                $parser,
                '//epp:response/epp:extension/dext:renData/dext:removedDeletionDate',
            ) !== null,
        );
    }
}
