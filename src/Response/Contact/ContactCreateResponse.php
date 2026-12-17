<?php

declare(strict_types=1);

namespace Eppresso\Response\Contact;

use Eppresso\Exception\EppParseException;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\XmlParser;

/**
 * Response from a contact:create command (RFC 5733 §3.2.1).
 */
readonly class ContactCreateResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public string $id,
        public \DateTimeImmutable $crDate,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws EppParseException If <contact:creData> lacks the id or crDate, or crDate is invalid.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $base = '//epp:response/epp:resData/contact:creData';

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            id:     $parser->requiredText($base . '/contact:id', 'contact:id'),
            crDate: $parser->requiredDate($base . '/contact:crDate', 'contact:crDate'),
        );
    }
}
