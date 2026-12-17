<?php

declare(strict_types=1);

namespace Eppresso\Response\Session;

/**
 * A single <statement> block within the server's DCP (Data Collection Policy).
 *
 * RFC 5730 §2.2 — <greeting><dcp><statement>
 */
readonly class DcpStatement
{
    /**
     * @param string[] $purposes   Names of <purpose> child elements (e.g. 'admin', 'prov').
     * @param string[] $recipients Names of <recipient> child elements (e.g. 'ours', 'public').
     * @param string   $retention  Name of the single <retention> child element (e.g. 'stated').
     */
    public function __construct(
        public array $purposes,
        public array $recipients,
        public string $retention,
    ) {
    }
}
