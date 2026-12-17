<?php

declare(strict_types=1);

namespace Eppresso\Response\Host;

use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\XmlParser;

/**
 * Response from a host:delete command (RFC 5732 §3.2.2).
 *
 * A delete response contains no <resData>; only the result code and transaction IDs.
 * Both 1000 (immediate) and 1001 (pending) are considered successful.
 */
readonly class HostDeleteResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
    ) {
        parent::__construct($meta);
    }

    public static function fromXmlParser(XmlParser $parser): self
    {
        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
        );
    }
}
