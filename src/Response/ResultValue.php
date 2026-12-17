<?php

declare(strict_types=1);

namespace Eppresso\Response;

/**
 * A <value> or <extValue> of a <result> (RFC 5730 §2.6): the element of the request that caused
 * the result, as serialized XML, and, for <extValue>, the reason.
 */
final readonly class ResultValue
{
    /**
     * @param string|null $value  The content of <value> as XML (e.g. "<obj:elem1>2525</obj:elem1>"); null when the
     *                            server sent no <value>, as EURid does in some <extValue>.
     * @param string|null $reason The <reason> of an <extValue>; null for a plain <value>.
     */
    public function __construct(
        public ?string $value,
        public ?string $reason = null,
    ) {
    }
}
