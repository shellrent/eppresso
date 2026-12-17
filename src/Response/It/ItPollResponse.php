<?php

declare(strict_types=1);

namespace Eppresso\Response\It;

use Eppresso\Model\It\Poll\ItPollMessage;
use Eppresso\Response\ResponseMeta;
use Eppresso\Response\Session\PollResponse;
use Eppresso\Xml\It\ItPollMessageParser;
use Eppresso\Xml\XmlParser;

/**
 * Response from a Registro.it poll command (Technical Guidelines v4.0, §4.3 and §6.7).
 *
 * Besides the queue data of PollResponse, $message is the typed payload of the message: one
 * of the ItPollMessage classes, ItUnknownMessage for a payload the client does not know or
 * cannot parse (the message can still be acknowledged), or null when the response carries no
 * payload (an empty queue, an ack).
 */
readonly class ItPollResponse extends PollResponse
{
    public function __construct(
        ResponseMeta $meta,
        int $msgCount,
        ?string $msgID,
        ?\DateTimeImmutable $qDate,
        ?string $msgText,
        ?\DOMElement $msgData,
        public ?ItPollMessage $message = null,
    ) {
        parent::__construct($meta, $msgCount, $msgID, $qDate, $msgText, $msgData);
    }

    /**
     * @throws \Eppresso\Exception\EppParseException If the XML is malformed.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $base = PollResponse::fromXmlParser($parser);

        return new self(
            meta:     ResponseMeta::fromXmlParser($parser),
            msgCount: $base->msgCount,
            msgID:    $base->msgID,
            qDate:    $base->qDate,
            msgText:  $base->msgText,
            msgData:  $base->msgData,
            message:  ItPollMessageParser::parse($parser),
        );
    }
}
