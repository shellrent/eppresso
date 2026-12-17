<?php

declare(strict_types=1);

namespace Eppresso\Response\ItCom;

use Eppresso\Response\AbstractResponse;
use Eppresso\Response\Domain\DomainUpdateResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\XmlParser;

readonly class ItComDomainUpdateResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
    ) {
        parent::__construct($meta);
    }

    public static function fromXmlParser(XmlParser $parser): self
    {
        $base = DomainUpdateResponse::fromXmlParser($parser);

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
        );
    }
}
