<?php

declare(strict_types=1);

namespace Eppresso\Enum;

/**
 * Operation type for the EPP <poll> command (RFC 5730 §2.9.2.3).
 */
enum PollOp: string
{
    /** Request the next message from the poll queue. */
    case Req = 'req';

    /** Acknowledge (dequeue) a specific message. Requires a msgID. */
    case Ack = 'ack';
}
