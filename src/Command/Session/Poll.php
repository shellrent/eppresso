<?php

declare(strict_types=1);

namespace Eppresso\Command\Session;

use Eppresso\Command\AbstractCommand;
use Eppresso\Enum\PollOp;
use Eppresso\Response\Session\PollResponse;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP <poll> command — reads or acknowledges messages from the poll queue.
 *
 * op=req  → retrieve the next message (no msgID required).
 * op=ack  → acknowledge and dequeue a specific message (msgID required).
 *
 * RFC 5730 §2.9.2.3
 *
 * @throws \InvalidArgumentException If op=ack is used without a msgID.
 *
 * @extends AbstractCommand<PollResponse>
 */
final class Poll extends AbstractCommand
{
    public function __construct(
        private readonly PollOp $op,
        private readonly ?string $msgID = null,
    ) {
        parent::__construct();

        if ($this->op === PollOp::Ack && $this->msgID === null) {
            throw new \InvalidArgumentException('Poll op=ack requires a non-null msgID.');
        }
    }

    public function isRetrySafe(): bool
    {
        return $this->op === PollOp::Req;
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $poll = $dom->createElement('poll');
        $poll->setAttribute('op', $this->op->value);

        if ($this->msgID !== null) {
            $poll->setAttribute('msgID', $this->msgID);
        }

        $command->appendChild($poll);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): PollResponse
    {
        return PollResponse::fromXmlParser($parser);
    }
}
