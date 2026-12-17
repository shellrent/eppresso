<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain\Dto\It;

use Eppresso\Enum\TransferOp;
use Eppresso\Model\It\ItTransferTrade;
use Eppresso\Validator\It\ItDomainValidator;

/**
 * A Registro.it domain transfer (Technical Guidelines v4.0, §3.4, §3.5 and §4.2.3), built with
 * one named constructor per operation.
 *
 * - The new Registrar sends request() or trade() with the authInfo of the domain, and can
 *   cancel() while the domain is in pendingTransfer.
 * - The current Registrar can approve() or reject(); without an answer the registry approves
 *   the transfer after one day.
 * - Both can query() the transfer.
 *
 * While the domain is in pendingTransfer, cancel, approve, reject and query need no authInfo.
 */
final readonly class ItDomainTransferData
{
    private function __construct(
        public string $name,
        public TransferOp $op,
        public ?string $authInfo = null,
        public ?ItTransferTrade $trade = null,
    ) {
    }

    /**
     * Requests the transfer of the domain to this Registrar (§3.4.2).
     *
     * @throws \InvalidArgumentException If the authInfo is empty.
     */
    public static function request(string $name, string $authInfo): self
    {
        self::assertAuthInfo($authInfo);

        return new self($name, TransferOp::Request, $authInfo);
    }

    /**
     * Requests the transfer with a change of Registrant (transfer-trade, §3.5): the domain moves
     * to this Registrar and to $newRegistrant, with $newAuthInfo, to give to the new Registrant.
     * The registry applies the rules of a request and of a Registrant change (§3.4.1, §3.3.1).
     *
     * @throws \InvalidArgumentException If an authInfo or the Registrant ID is empty, the new authInfo is
     *                                   not 8 to 32 characters, or it equals the current one.
     */
    public static function trade(string $name, string $authInfo, string $newRegistrant, string $newAuthInfo): self
    {
        self::assertAuthInfo($authInfo);
        if (trim($newRegistrant) === '') {
            throw new \InvalidArgumentException('Registro.it transfer-trade: the new Registrant ID is empty.');
        }
        ItDomainValidator::assertAuthInfo($newAuthInfo, 'transfer-trade');
        if ($newAuthInfo === $authInfo) {
            throw new \InvalidArgumentException(
                'Registro.it transfer-trade: the new authInfo must differ from the current one.',
            );
        }

        return new self($name, TransferOp::Request, $authInfo, new ItTransferTrade($newRegistrant, $newAuthInfo));
    }

    /**
     * The state of the transfer in progress or of the last one (§4.2.3).
     */
    public static function query(string $name, ?string $authInfo = null): self
    {
        return new self($name, TransferOp::Query, $authInfo);
    }

    /**
     * The new Registrar withdraws its request (§3.4.4).
     */
    public static function cancel(string $name, ?string $authInfo = null): self
    {
        return new self($name, TransferOp::Cancel, $authInfo);
    }

    /**
     * The current Registrar accepts the transfer (§3.4.6).
     */
    public static function approve(string $name, ?string $authInfo = null): self
    {
        return new self($name, TransferOp::Approve, $authInfo);
    }

    /**
     * The current Registrar refuses the transfer (§3.4.8); allowed only after an order of the
     * competent authorities (§2.3.1).
     */
    public static function reject(string $name, ?string $authInfo = null): self
    {
        return new self($name, TransferOp::Reject, $authInfo);
    }

    /**
     * @throws \InvalidArgumentException
     */
    private static function assertAuthInfo(string $authInfo): void
    {
        if ($authInfo === '') {
            throw new \InvalidArgumentException('Registro.it transfer: the authInfo of the domain is required.');
        }
    }
}
