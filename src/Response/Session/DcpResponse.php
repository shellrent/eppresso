<?php

declare(strict_types=1);

namespace Eppresso\Response\Session;

/**
 * The server's Data Collection Policy (DCP) from a <greeting>.
 *
 * RFC 5730 §2.2 — <greeting><dcp>
 */
readonly class DcpResponse
{
    /**
     * @param string         $access     Name of the <access> child element (e.g. 'all', 'none', 'personal').
     * @param DcpStatement[] $statements One or more <statement> entries.
     * @param string|null    $expiry     Optional expiry indicator text (e.g. 'absolute' date or 'relative' duration).
     */
    public function __construct(
        public string $access,
        public array $statements,
        public ?string $expiry = null,
    ) {
    }
}
