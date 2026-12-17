<?php

declare(strict_types=1);

namespace Eppresso\Tests\Support\Response;

use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\XmlParser;

/**
 * Response of the stub commands used in tests: only the result and the transaction IDs.
 */
final readonly class ResultOnlyResponse extends AbstractResponse
{
    public static function fromXmlParser(XmlParser $parser): self
    {
        return new self(ResponseMeta::fromXmlParser($parser));
    }
}
