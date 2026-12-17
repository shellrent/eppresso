<?php

declare(strict_types=1);

namespace Eppresso\Validator\It;

use Eppresso\Model\It\ItRegistrantData;

/**
 * Client-side checks of the edu.it rules ("Gestione delle operazioni sui nomi a dominio nel SLD
 * edu.it", addendum v1.0 to the Technical Guidelines, §2).
 *
 * A Registrant with a schoolCode is an edu.it Registrant: ItContactCreateData applies these
 * rules through ItContactValidator, so a non-compliant contact fails before sending. What needs
 * the registry data is left to the server: whether the schoolCode exists, is active and belongs
 * to the regCode (reason codes 8101-8105), and, at domain create, whether the Registrant has a
 * schoolCode (9102) and whether the domain is reserved to another school (9103).
 */
final class EduItValidator
{
    /**
     * True if $domainName is in the edu.it second-level domain, e.g. "myschool.edu.it".
     */
    public static function isEduItDomain(string $domainName): bool
    {
        return preg_match('/\.edu\.it\.?$/i', trim($domainName)) === 1;
    }

    /**
     * True if the Registrant is an edu.it Registrant, that is it has a schoolCode.
     */
    public static function isEduItRegistrant(ItRegistrantData $registrant): bool
    {
        return $registrant->schoolCode !== null;
    }

    /**
     * Checks an edu.it Registrant (addendum §2): nationality IT, entity type 2, 4 or 5 (reason
     * code 8100 otherwise), a numeric tax code (codice fiscale numerico, 11 digits) as regCode, and a
     * non-empty schoolCode (codice meccanografico; the addendum does not define its format). A
     * Registrant without schoolCode is not an edu.it Registrant and is not checked.
     *
     * @throws \InvalidArgumentException If the Registrant has a schoolCode and breaks a rule.
     */
    public static function assertRegistrant(ItRegistrantData $registrant): void
    {
        $schoolCode = $registrant->schoolCode;
        if ($schoolCode === null) {
            return;
        }

        if (trim($schoolCode) === '') {
            self::fail('the schoolCode (codice meccanografico) is empty');
        }

        if (strtoupper($registrant->nationalityCode) !== 'IT') {
            self::fail(sprintf('the nationality must be IT, %s given', $registrant->nationalityCode));
        }

        if (!$registrant->entityType->isValidForEduIt()) {
            self::fail(sprintf(
                'the entity type must be 2 (private school run for profit), 4 (private school run by a non-profit) '
                . 'or 5 (school run by a public body), %d given (reason code 8100)',
                $registrant->entityType->value,
            ));
        }

        if (preg_match('/^\d{11}$/', $registrant->regCode) !== 1) {
            self::fail(sprintf(
                'the regCode must be the numeric tax code of the school (11 digits), "%s" given',
                $registrant->regCode,
            ));
        }
    }

    /**
     * @throws \InvalidArgumentException
     */
    private static function fail(string $reason): never
    {
        throw new \InvalidArgumentException('Registro.it edu.it Registrant: ' . $reason . '.');
    }
}
