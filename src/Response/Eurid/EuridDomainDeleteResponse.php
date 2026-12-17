<?php

declare(strict_types=1);

namespace Eppresso\Response\Eurid;

use Eppresso\Enum\Eurid\EuridDomainDeleteMode;
use Eppresso\Response\Domain\DomainDeleteResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\XmlParser;

/**
 * Response from an EURid domain:delete (Registration Guidelines Part 2, June 2026, Table 75).
 *
 * EURid answers 1000 only for an immediate delete and 1001 when the deletion is scheduled.
 * $mode is the mode of the request.
 */
readonly class EuridDomainDeleteResponse extends DomainDeleteResponse
{
    public function __construct(
        ResponseMeta $meta,
        public EuridDomainDeleteMode $mode,
    ) {
        parent::__construct($meta);
    }

    public static function fromXmlParserFor(XmlParser $parser, EuridDomainDeleteMode $mode): self
    {
        return new self(ResponseMeta::fromXmlParser($parser), $mode);
    }

    /**
     * True when the domain was deleted at once (immediate delete answered with 1000).
     */
    public function isDeleted(): bool
    {
        return $this->mode === EuridDomainDeleteMode::Immediate && $this->resultCode === 1000;
    }

    /**
     * True when the deletion is scheduled (1001): it happens at the date or at the next
     * deletion job.
     */
    public function isScheduled(): bool
    {
        return $this->resultCode === 1001;
    }
}
