<?php

declare(strict_types=1);

namespace Eppresso\Response;

use Eppresso\Exception\EppParseException;
use Eppresso\Xml\XmlParser;

/**
 * The parts shared by every EPP response, read once by AbstractResponse subclasses.
 */
final readonly class ResponseMeta
{
    /**
     * @param list<UnhandledNamespace> $unhandledNamespaces Data moved into <extValue> (RFC 9038).
     */
    public function __construct(
        public int $resultCode,
        public string $resultMsg,
        public ?string $clTRID,
        public ?string $svTRID,
        public ?MessageQueue $messageQueue = null,
        public array $unhandledNamespaces = [],
    ) {
    }

    /**
     * @throws EppParseException If the response has no result code, or an invalid queue date.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        return new self(
            $parser->getResultCode(),
            $parser->getResultMsg(),
            $parser->getClTRID(),
            $parser->getSvTRID(),
            self::messageQueue($parser),
            $parser->getUnhandledNamespaces(),
        );
    }

    /**
     * @throws EppParseException
     */
    private static function messageQueue(XmlParser $parser): ?MessageQueue
    {
        $nodes = $parser->getXPath()->query('//epp:response/epp:msgQ');
        $msgQ  = $nodes !== false ? $nodes->item(0) : null;
        if (!$msgQ instanceof \DOMElement) {
            return null;
        }

        $id = $msgQ->getAttribute('id');

        return new MessageQueue(
            (int) $msgQ->getAttribute('count'),
            $id !== '' ? $id : null,
            $parser->optionalDate('epp:qDate', 'msgQ/qDate', $msgQ),
            $parser->optionalText('epp:msg', $msgQ),
        );
    }
}
