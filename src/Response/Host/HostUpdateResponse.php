<?php

declare(strict_types=1);

namespace Eppresso\Response\Host;

use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\XmlParser;

/**
 * Response from a host:update command (RFC 5732 §3.2.3).
 *
 * An update response contains no <resData>; only the result code and transaction IDs.
 */
readonly class HostUpdateResponse extends AbstractResponse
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
