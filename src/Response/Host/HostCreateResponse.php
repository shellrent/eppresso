<?php

declare(strict_types=1);

namespace Eppresso\Response\Host;

use Eppresso\Exception\EppParseException;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\XmlParser;

/**
 * Response from a host:create command (RFC 5732 §3.2.1).
 */
readonly class HostCreateResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public string $name,
        public \DateTimeImmutable $crDate,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws EppParseException If <host:creData> lacks the name or crDate, or crDate is invalid.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $base = '//epp:response/epp:resData/host:creData';

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            name:   $parser->requiredText($base . '/host:name', 'host:name'),
            crDate: $parser->requiredDate($base . '/host:crDate', 'host:crDate'),
        );
    }
}
