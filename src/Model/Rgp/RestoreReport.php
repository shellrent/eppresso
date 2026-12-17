<?php

declare(strict_types=1);

namespace Eppresso\Model\Rgp;

/**
 * The restore report of RFC 3915 §4.2.5 (<rgp:restore op="report">), sent after a restore
 * request by the registries that require it (e.g. the ICANN gTLDs). The texts are sent as text.
 */
readonly class RestoreReport
{
    /** The two statements that RFC 3915 asks for, as in its example. */
    public const string STATEMENT_NOT_FOR_ITSELF = 'This registrar has not restored the Registered Name in order to '
        . 'assume the rights to use or sell the Registered Name for itself or for any third party.';
    public const string STATEMENT_FACTUAL = 'The information in this report is true to best of this registrar\'s '
        . 'knowledge, and this registrar acknowledges that intentionally supplying false information in this report '
        . 'shall constitute an incurable material breach of the Registry-Registrar Agreement.';

    /**
     * @param string             $preData    Registration data before the delete.
     * @param string             $postData   Registration data when the report is sent.
     * @param \DateTimeImmutable $delTime    When the delete was sent.
     * @param \DateTimeImmutable $resTime    When the restore request was sent.
     * @param string             $resReason  Why the domain is restored.
     * @param list<string>       $statements One or two statements; by default the two of RFC 3915.
     * @param string|null        $other      Information supporting the statements.
     * @param string|null        $lang       Language of reason and statements when not English.
     * @throws \InvalidArgumentException If a mandatory text is blank or there are not 1 or 2 statements.
     */
    public function __construct(
        public string $preData,
        public string $postData,
        public \DateTimeImmutable $delTime,
        public \DateTimeImmutable $resTime,
        public string $resReason,
        public array $statements = [self::STATEMENT_NOT_FOR_ITSELF, self::STATEMENT_FACTUAL],
        public ?string $other = null,
        public ?string $lang = null,
    ) {
        foreach (['preData' => $preData, 'postData' => $postData, 'resReason' => $resReason] as $field => $value) {
            if (trim($value) === '') {
                throw new \InvalidArgumentException(sprintf('The restore report %s must not be blank.', $field));
            }
        }

        if ($statements === [] || count($statements) > 2) {
            throw new \InvalidArgumentException('A restore report has one or two statements (RFC 3915 §4.2.5).');
        }
    }
}
