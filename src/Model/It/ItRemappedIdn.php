<?php

declare(strict_types=1);

namespace Eppresso\Model\It;

/**
 * An IDN domain registered with "remapped" characters (extdom:remappedIdnData).
 *
 * Registro.it replaces some combinations of characters with a single character before
 * registering an IDN name, and reports the name requested and the name created
 * (Technical Guidelines v4.0, §2.2.2).
 */
readonly class ItRemappedIdn
{
    public function __construct(
        public string $requested,
        public string $created,
    ) {
    }
}
