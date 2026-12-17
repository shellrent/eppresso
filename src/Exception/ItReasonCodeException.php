<?php

declare(strict_types=1);

namespace Eppresso\Exception;

use Eppresso\Model\It\ItWrongValue;
use Eppresso\Response\EppResult;

/**
 * Thrown for Registro.it EPP errors that include an extepp:reasonCode.
 *
 * The reasonCode provides more specific information beyond the standard EPP result code.
 * Ranges: 4xxx generic, 5xxx session, 6xxx accounting, 7xxx DNS, 8xxx contact, 9xxx domain, 10xxx DNSSEC.
 */
final class ItReasonCodeException extends EppCommandException
{
    /**
     * @param list<EppResult>    $results    Every <result> of the response.
     * @param ItWrongValue|null  $wrongValue The extepp:wrongValue: element, namespace and value of the
     *                                       request that caused the error.
     */
    public function __construct(
        int $resultCode,
        string $resultMsg,
        public readonly int $reasonCode,
        ?string $reason = null,
        ?string $clTRID = null,
        ?string $svTRID = null,
        array $results = [],
        public readonly ?ItWrongValue $wrongValue = null,
    ) {
        parent::__construct(
            resultCode: $resultCode,
            resultMsg: $resultMsg,
            reason: $reason,
            clTRID: $clTRID,
            svTRID: $svTRID,
            results: $results,
        );
    }
}
