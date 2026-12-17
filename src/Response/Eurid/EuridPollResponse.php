<?php

declare(strict_types=1);

namespace Eppresso\Response\Eurid;

use Eppresso\Model\Eurid\EuridPollMessage;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Response\Session\PollResponse;
use Eppresso\Xml\Eurid\EuridXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from a <poll> command for EURid, with structured poll-1.2:pollData.
 *
 * Extends the base PollResponse by parsing the <poll-1.2:pollData> element
 * from <resData> into an EuridPollMessage when present.
 *
 * Result codes:
 *   1300 — queue empty (no messages); pollData is null
 *   1301 — message present; ack to dequeue
 *   1000 — ack completed successfully
 */
readonly class EuridPollResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public int $msgCount,
        public ?string $msgID,
        public ?\DateTimeImmutable $qDate,
        public ?string $msgText,
        public ?EuridPollMessage $pollData,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws \Eppresso\Exception\EppParseException If the XML is malformed, or pollData lacks a mandatory
     *                                                 element or has a non-numeric code.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $base     = PollResponse::fromXmlParser($parser);
        $node     = EuridXml::element($parser, '//epp:response/epp:resData/poll12:pollData');
        $pollData = null;

        if ($node !== null) {
            $code = $parser->requiredText('poll12:code', 'poll-1.2:code', $node);
            if (preg_match('/^-?\d+$/', $code) !== 1) {
                throw $parser->fieldException(
                    sprintf('Invalid number "%s" for poll-1.2:code', $code),
                    'poll-1.2:code',
                    $code,
                );
            }

            $pollData = new EuridPollMessage(
                context:       $parser->requiredText('poll12:context', 'poll-1.2:context', $node),
                objectType:    $parser->requiredText('poll12:objectType', 'poll-1.2:objectType', $node),
                object:        $parser->requiredText('poll12:object', 'poll-1.2:object', $node),
                objectUnicode: $parser->optionalText('poll12:objectUnicode', $node),
                action:        $parser->requiredText('poll12:action', 'poll-1.2:action', $node),
                code:          (int) $code,
                detail:        $parser->optionalText('poll12:detail', $node),
                registrar:     $parser->optionalText('poll12:registrar', $node),
            );
        }

        return new self(
            meta:     ResponseMeta::fromXmlParser($parser),
            msgCount: $base->msgCount,
            msgID:    $base->msgID,
            qDate:    $base->qDate,
            msgText:  $base->msgText,
            pollData: $pollData,
        );
    }
}
