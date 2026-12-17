<?php

declare(strict_types=1);

namespace Eppresso\Response\Eurid;

use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\XmlParser;

/**
 * Response from an EURid create, update or delete of a name server group or a key group: only
 * the result and the transaction IDs.
 */
readonly class EuridGroupResponse extends AbstractResponse
{
    public static function fromXmlParser(XmlParser $parser): self
    {
        return new self(ResponseMeta::fromXmlParser($parser));
    }
}
