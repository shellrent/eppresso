<?php

declare(strict_types=1);

namespace Eppresso\Model\It;

/**
 * The change of Registrant requested with a Registro.it transfer (extdom:trade/transferTrade,
 * Technical Guidelines v4.0, §3.9).
 */
readonly class ItTransferTrade
{
    /**
     * @param string      $newRegistrant ID of the new Registrant.
     * @param string|null $newAuthInfo   The new domain authInfo, when the registry sends it.
     */
    public function __construct(
        public string $newRegistrant,
        public ?string $newAuthInfo = null,
    ) {
    }
}
