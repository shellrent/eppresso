<?php

declare(strict_types=1);

namespace Eppresso\Model\It;

use Eppresso\Enum\TransferStatus;

/**
 * The state of a Registro.it transfer (domain:trnData, Technical Guidelines v4.0, §3.4 and
 * §4.2.3). $trade is set for a transfer with change of Registrant (extdom:trade), when the
 * registry shows it: to the Registrar that requested the transfer-trade.
 */
readonly class ItTransfer
{
    public function __construct(
        public string $name,
        public TransferStatus $trStatus,
        public string $reID,
        public \DateTimeImmutable $reDate,
        public string $acID,
        public \DateTimeImmutable $acDate,
        public ?\DateTimeImmutable $exDate = null,
        public ?ItTransferTrade $trade = null,
    ) {
    }
}
