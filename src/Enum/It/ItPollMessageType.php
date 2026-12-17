<?php

declare(strict_types=1);

namespace Eppresso\Enum\It;

/**
 * Kinds of Registro.it poll messages, one per payload of the table in Technical Guidelines
 * v4.0, §6.7.4. The message text (msgQ/msg) tells the events of the same kind apart, e.g.
 * "redemptionPeriod is started" and "Hold by server is started" are both a StatusChange.
 */
enum ItPollMessageType: string
{
    /** extepp:passwdReminder — "Password will expire soon". */
    case PasswordReminder = 'passwordReminder';

    /** extepp:wrongNamespaceReminder — "Wrong namespace in Login Request". */
    case WrongNamespace = 'wrongNamespace';

    /** extepp:creditMsgData — credit under the threshold, low, out of funds or back to normal. */
    case Credit = 'credit';

    /** extdom:remappedIdnData — "Requested IDN domain contains remapped chars". */
    case RemappedIdn = 'remappedIdn';

    /** extdom:dnsErrorMsgData — "DNS check ended unsuccessfully". */
    case DnsError = 'dnsError';

    /** extdom:dnsWarningMsgData — "DNS check ended successfully with warning". */
    case DnsWarning = 'dnsWarning';

    /** extdom:chgStatusMsgData — a domain changed status (DNS check passed, grace periods, holds, locks, …). */
    case StatusChange = 'statusChange';

    /** extdom:simpleMsgData — domain deleted, reassigned, or reserved domain registered. */
    case Simple = 'simple';

    /** extdom:dlgMsgData — "Lost delegation": a deleted domain had name servers used by other domains. */
    case LostDelegation = 'lostDelegation';

    /** domain:trnData, with extdom:trade for a transfer with change of Registrant. */
    case Transfer = 'transfer';

    /** extdom:delayedDebitAndRefundMsgData — refund or debit of a renew or transfer. */
    case DebitOrRefund = 'debitOrRefund';

    /** extdom:refundRenewsForBulkTransferMsgData — refund of the renews of a bulk transfer. */
    case BulkTransferRefund = 'bulkTransferRefund';

    /** contact:infData with extcon:infData — a Registrant updated by the Registry. */
    case ContactUpdate = 'contactUpdate';

    /** A payload the client does not know; the XML is available. */
    case Unknown = 'unknown';
}
