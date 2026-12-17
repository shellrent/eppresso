<?php

declare(strict_types=1);

namespace Eppresso\Xml;

use Eppresso\Enum\TransferStatus;
use Eppresso\Exception\EppParseException;
use Eppresso\Model\PendingActionData;
use Eppresso\Model\TransferData;
use Eppresso\Xml\Namespace\RfcNamespaces;

/**
 * Reads the <trnData> and <panData> of domains and contacts (RFC 5731, RFC 5733), in transfer
 * responses and poll messages.
 */
final class TransferXml
{
    /**
     * @param \DOMElement $data A domain:trnData or contact:trnData element.
     * @throws EppParseException If a mandatory field is missing or invalid.
     */
    public static function transfer(XmlParser $parser, \DOMElement $data): TransferData
    {
        $p  = self::prefix($data);
        $id = $p === 'domain' ? 'domain:name' : 'contact:id';

        return new TransferData(
            object:   $p,
            id:       $parser->requiredText($id, $id, $data),
            trStatus: $parser->parseEnum(
                TransferStatus::class,
                $parser->requiredText("$p:trStatus", "$p:trStatus", $data),
                "$p:trStatus",
            ),
            reID:     $parser->requiredText("$p:reID", "$p:reID", $data),
            reDate:   $parser->requiredDate("$p:reDate", "$p:reDate", $data),
            acID:     $parser->optionalText("$p:acID", $data),
            acDate:   $parser->optionalDate("$p:acDate", "$p:acDate", $data),
            exDate:   $p === 'domain' ? $parser->optionalDate('domain:exDate', 'domain:exDate', $data) : null,
        );
    }

    /**
     * @param \DOMElement $data A domain:panData or contact:panData element.
     * @throws EppParseException If a mandatory field is missing or invalid.
     */
    public static function pendingAction(XmlParser $parser, \DOMElement $data): PendingActionData
    {
        $p      = self::prefix($data);
        $idPath = $p === 'domain' ? 'domain:name' : 'contact:id';
        $id     = $parser->getXPath()->query($idPath, $data);
        $idNode = $id !== false ? $id->item(0) : null;
        $result = $idNode instanceof \DOMElement ? $idNode->getAttribute('paResult') : '';

        return new PendingActionData(
            object:   $p,
            id:       $parser->requiredText($idPath, $idPath, $data),
            approved: match ($result) {
                '1', 'true'  => true,
                '0', 'false' => false,
                default      => throw $parser->fieldException(
                    sprintf('Invalid paResult "%s"', $result),
                    "$idPath/@paResult",
                    $result,
                ),
            },
            clTRID:   $parser->optionalText("$p:paTRID/epp:clTRID", $data),
            svTRID:   $parser->requiredText("$p:paTRID/epp:svTRID", "$p:paTRID/svTRID", $data),
            date:     $parser->requiredDate("$p:paDate", "$p:paDate", $data),
        );
    }

    /**
     * @return 'domain'|'contact'
     */
    private static function prefix(\DOMElement $data): string
    {
        return $data->namespaceURI === RfcNamespaces::CONTACT ? 'contact' : 'domain';
    }
}
