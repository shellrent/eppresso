<?php

declare(strict_types=1);

namespace Eppresso\Tests\Support\Xsd;

/**
 * Root XML schemas used to validate EPP messages in tests.
 *
 * Each case points to a schema that imports every schema of one registry profile;
 * see tests/fixtures/xsd/README.md for the sources and versions.
 */
enum EppSchema: string
{
    /** IANA schemas: generic RFC EPP and .it.com. */
    case Rfc = 'rfc/all.xsd';

    /** Schemas published by Registro.it for .it and edu.it. */
    case RegistroIt = 'it/all.xsd';

    /** Schemas published by EURid for .eu. */
    case Eurid = 'eu/global.xsd';

    public function path(): string
    {
        return dirname(__DIR__, 2) . '/fixtures/xsd/' . $this->value;
    }
}
