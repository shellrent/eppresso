<?php

declare(strict_types=1);

namespace Eppresso\Response\Session;

use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\XmlParser;

/**
 * Response from a <logout> command (RFC 5730 §2.9.1.2).
 *
 * A logout response contains no <resData>; only the result code and transaction IDs.
 * The expected success code is 1500 ("Command completed successfully; ending session").
 */
readonly class LogoutResponse extends AbstractResponse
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
