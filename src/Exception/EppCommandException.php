<?php

declare(strict_types=1);

namespace Eppresso\Exception;

use Eppresso\Response\EppResult;

/**
 * Thrown when the EPP server returns a result code >= 2000 (application-level error).
 *
 * resultCode, resultMsg and reason come from the first <result>; results holds every
 * <result> with its <value> and <extValue> elements (RFC 5730 §2.6), e.g. the XML validation
 * errors of EURid with line and column.
 */
class EppCommandException extends EppException
{
    /** Longest message built from the reasons; the full list stays in $results. */
    private const int MAX_MESSAGE_LENGTH = 500;

    /**
     * @param list<EppResult> $results Every <result> of the response.
     */
    public function __construct(
        public readonly int $resultCode,
        public readonly string $resultMsg,
        public readonly ?string $reason = null,
        public readonly ?string $clTRID = null,
        public readonly ?string $svTRID = null,
        public readonly array $results = [],
    ) {
        parent::__construct(self::message($resultCode, $resultMsg, $reason, $results), $resultCode);
    }

    /**
     * Every reason of every result, in order, without duplicates.
     *
     * @return list<string>
     */
    public function getReasons(): array
    {
        return self::reasonsOf($this->results, $this->reason);
    }

    /**
     * @param list<EppResult> $results
     * @return list<string>
     */
    private static function reasonsOf(array $results, ?string $reason): array
    {
        $reasons = [];
        foreach ($results as $result) {
            array_push($reasons, ...$result->reasons());
        }
        if ($reasons === [] && $reason !== null) {
            $reasons[] = $reason;
        }

        return array_values(array_unique($reasons));
    }

    /**
     * "[code] message — reason; reason", without the <value> elements, which may hold data of the
     * request.
     *
     * @param list<EppResult> $results
     */
    private static function message(int $resultCode, string $resultMsg, ?string $reason, array $results): string
    {
        $message = sprintf('[%d] %s', $resultCode, $resultMsg);
        $reasons = self::reasonsOf($results, $reason);
        if ($reasons !== []) {
            $message .= ' — ' . implode('; ', $reasons);
        }

        // Cut at a character boundary, not inside a multibyte sequence.
        if (preg_match('/^.{' . self::MAX_MESSAGE_LENGTH . '}(?=.)/su', $message, $match) === 1) {
            return $match[0] . '…';
        }

        return $message;
    }
}
