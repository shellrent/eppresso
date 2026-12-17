<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Response\Eurid\EuridRegistrarFinanceResponse;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * EURid info registrarFinance (Registration Guidelines Part 2, June 2026, §10.2): the credit of the Registrar account.
 *
 * @extends AbstractEuridObjectCommand<EuridRegistrarFinanceResponse>
 */
final class EuridRegistrarFinanceInfo extends AbstractEuridObjectCommand
{
    public function isRetrySafe(): bool
    {
        return true;
    }

    public function toXml(): string
    {
        // The prefix of the official examples (Annex D.8).
        return $this->objectCommand(
            'info',
            EuridNamespaces::REGISTRAR_FINANCE,
            'registrar',
            static function (): void {
            },
        );
    }

    public function parseResponse(XmlParser $parser): EuridRegistrarFinanceResponse
    {
        return EuridRegistrarFinanceResponse::fromXmlParser($parser);
    }
}
