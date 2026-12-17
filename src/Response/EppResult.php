<?php

declare(strict_types=1);

namespace Eppresso\Response;

/**
 * One <result> of a response. RFC 5730 §2.6 allows several results, each with values that point
 * to the parts of the request that caused it.
 */
final readonly class EppResult
{
    /**
     * @param list<ResultValue> $values The <value> and <extValue> elements, in document order.
     */
    public function __construct(
        public int $code,
        public string $msg,
        public array $values = [],
    ) {
    }

    /**
     * The reasons of the <extValue> elements.
     *
     * @return list<string>
     */
    public function reasons(): array
    {
        return array_values(array_filter(array_map(
            static fn (ResultValue $value): ?string => $value->reason,
            $this->values,
        ), static fn (?string $reason): bool => $reason !== null && $reason !== ''));
    }
}
