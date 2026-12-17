<?php

declare(strict_types=1);

namespace Eppresso\Response\Session;

use Eppresso\Exception\EppParseException;
use Eppresso\Model\PendingActionData;
use Eppresso\Model\TransferData;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\TransferXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from a <poll> command (RFC 5730 §2.9.2.3).
 *
 * Result codes:
 *   1300 — queue empty (no messages)
 *   1301 — message present; ack to dequeue
 *   1000 — ack completed successfully
 *
 * Both 1300 and 1301 are < 2000 and therefore treated as successes by XmlParser::isSuccess().
 */
readonly class PollResponse extends AbstractResponse
{
    /**
     * @param int                  $msgCount   Value of <msgQ count="..."> (0 when queue is empty).
     * @param string|null          $msgID      Value of <msgQ id="..."> (null when queue is empty).
     * @param \DateTimeImmutable|null $qDate   Timestamp from <qDate> (null when no message).
     * @param string|null          $msgText    Text content of <msg> (null when no message).
     * @param \DOMElement|null     $msgData    First child element of <resData>, or, when the server moved
     *                                         it into <extValue> because its namespace was not declared
     *                                         at login (RFC 9038), the first element moved there; null
     *                                         when there is none.
     * @param TransferData|null      $transfer      The domain:trnData or contact:trnData of a transfer
     *                                              message (RFC 5731, RFC 5733).
     * @param PendingActionData|null $pendingAction The domain:panData or contact:panData of a pending
     *                                              action message (RFC 5731 §3.3, RFC 5733 §3.3).
     */
    public function __construct(
        ResponseMeta $meta,
        public int $msgCount,
        public ?string $msgID,
        public ?\DateTimeImmutable $qDate,
        public ?string $msgText,
        public ?\DOMElement $msgData,
        public ?TransferData $transfer = null,
        public ?PendingActionData $pendingAction = null,
    ) {
        parent::__construct($meta);
    }

    public static function fromXmlParser(XmlParser $parser): self
    {
        $xpath = $parser->getXPath();

        // <msgQ count="..." id="...">
        $msgQNodes = $xpath->query('//epp:response/epp:msgQ');
        $msgQNode  = ($msgQNodes !== false && $msgQNodes->length > 0)
            ? $msgQNodes->item(0)
            : null;

        $msgCount = 0;
        $msgID    = null;

        if ($msgQNode instanceof \DOMElement) {
            $msgCount = (int) $msgQNode->getAttribute('count');
            $idAttr   = $msgQNode->getAttribute('id');
            // Only expose msgID when the queue is non-empty
            if ($msgCount > 0 && $idAttr !== '' && $idAttr !== '0') {
                $msgID = $idAttr;
            }
        }

        // <qDate>
        $qDate    = null;
        $qDateEl  = self::queryFirst($xpath, '//epp:response/epp:msgQ/epp:qDate');
        if ($qDateEl !== null) {
            $text = trim($qDateEl->textContent);
            if ($text !== '') {
                try {
                    $qDate = new \DateTimeImmutable($text);
                } catch (\Exception) {
                    // Leave null on parse failure
                }
            }
        }

        // <msg>
        $msgText = null;
        $msgEl   = self::queryFirst($xpath, '//epp:response/epp:msgQ/epp:msg');
        if ($msgEl !== null) {
            $text    = trim($msgEl->textContent);
            $msgText = $text !== '' ? $text : null;
        }

        // <resData> first child element (raw payload)
        $msgData = null;
        $resData = $parser->getResData();
        if ($resData !== null) {
            foreach ($resData->childNodes as $child) {
                if ($child instanceof \DOMElement) {
                    $msgData = $child;
                    break;
                }
            }
        }

        $meta = ResponseMeta::fromXmlParser($parser);
        if ($msgData === null && $meta->unhandledNamespaces !== []) {
            $msgData = $meta->unhandledNamespaces[0]->element;
        }

        return new self(
            meta:          $meta,
            msgCount:      $msgCount,
            msgID:         $msgID,
            qDate:         $qDate,
            msgText:       $msgText,
            msgData:       $msgData,
            transfer:      self::typed($parser, $msgData, 'trnData'),
            pendingAction: self::typed($parser, $msgData, 'panData'),
        );
    }

    /**
     * The typed trnData or panData of domains and contacts. A payload that cannot be read stays
     * only in $msgData: a message must never block the queue.
     *
     * @template T of 'trnData'|'panData'
     * @param T $localName
     * @return (T is 'trnData' ? TransferData : PendingActionData)|null
     */
    private static function typed(
        XmlParser $parser,
        ?\DOMElement $data,
        string $localName,
    ): TransferData|PendingActionData|null {
        if (
            $data === null
            || $data->localName !== $localName
            || !in_array($data->namespaceURI, [RfcNamespaces::DOMAIN, RfcNamespaces::CONTACT], true)
        ) {
            return null;
        }

        try {
            return $localName === 'trnData'
                ? TransferXml::transfer($parser, $data)
                : TransferXml::pendingAction($parser, $data);
        } catch (EppParseException) {
            return null;
        }
    }

    private static function queryFirst(\DOMXPath $xpath, string $query): ?\DOMElement
    {
        $nodes = $xpath->query($query);
        if ($nodes === false) {
            return null;
        }
        $node = $nodes->item(0);
        return $node instanceof \DOMElement ? $node : null;
    }
}
