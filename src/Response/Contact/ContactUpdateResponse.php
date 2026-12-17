<?php

declare(strict_types=1);

namespace Eppresso\Response\Contact;

use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\XmlParser;

/**
 * Response from a contact:update command (RFC 5733 §3.2.3).
 *
 * An update response contains no <resData>; only the result code and transaction IDs.
 */
readonly class ContactUpdateResponse extends AbstractResponse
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
