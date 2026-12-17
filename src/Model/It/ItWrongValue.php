<?php

declare(strict_types=1);

namespace Eppresso\Model\It;

/**
 * The extepp:wrongValue of a Registro.it error: the element of the request with the wrong value.
 */
final readonly class ItWrongValue
{
    public function __construct(
        public string $element,
        public string $namespace,
        public string $value,
    ) {
    }
}
