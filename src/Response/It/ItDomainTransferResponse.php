<?php

declare(strict_types=1);

namespace Eppresso\Response\It;

use Eppresso\Enum\TransferStatus;
use Eppresso\Model\It\ItTransfer;
use Eppresso\Model\It\ItTransferTrade;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\XmlParser;

/**
 * Response from a Registro.it domain:transfer (Technical Guidelines v4.0, §3.4, §3.5 and
 * §4.2.3).
 *
 * $transfer is the domain:trnData of the response, with the extdom:trade data when the
 * registry shows them; it is null when the response has no domain:trnData.
 */
readonly class ItDomainTransferResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public ?ItTransfer $transfer = null,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws \Eppresso\Exception\EppParseException If domain:trnData is present but incomplete.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        return new self(
            meta:     ResponseMeta::fromXmlParser($parser),
            transfer: self::transferFrom($parser),
        );
    }

    /**
     * Reads domain:trnData and extdom:trade, in a transfer response or a poll message.
     *
     * @internal
     * @throws \Eppresso\Exception\EppParseException If domain:trnData is present but incomplete.
     */
    public static function transferFrom(XmlParser $parser): ?ItTransfer
    {
        $xpath = $parser->getXPath();
        $nodes = $xpath->query('//epp:response/epp:resData/domain:trnData');
        $node  = $nodes !== false ? $nodes->item(0) : null;
        if (!$node instanceof \DOMElement) {
            return null;
        }

        $trade      = null;
        $tradeNodes = $xpath->query('//epp:response/epp:extension/extdom:trade/extdom:transferTrade');
        $tradeNode  = $tradeNodes !== false ? $tradeNodes->item(0) : null;
        if ($tradeNode instanceof \DOMElement) {
            $trade = new ItTransferTrade(
                newRegistrant: $parser->requiredText('extdom:newRegistrant', 'extdom:newRegistrant', $tradeNode),
                newAuthInfo:   $parser->optionalText('extdom:newAuthInfo/extdom:pw', $tradeNode),
            );
        }

        return new ItTransfer(
            name:     $parser->requiredText('domain:name', 'domain:name', $node),
            trStatus: $parser->parseEnum(
                TransferStatus::class,
                $parser->requiredText('domain:trStatus', 'domain:trStatus', $node),
                'domain:trStatus',
            ),
            reID:     $parser->requiredText('domain:reID', 'domain:reID', $node),
            reDate:   $parser->requiredDate('domain:reDate', 'domain:reDate', $node),
            acID:     $parser->requiredText('domain:acID', 'domain:acID', $node),
            acDate:   $parser->requiredDate('domain:acDate', 'domain:acDate', $node),
            exDate:   $parser->optionalDate('domain:exDate', 'domain:exDate', $node),
            trade:    $trade,
        );
    }
}
