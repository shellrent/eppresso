<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Response\Eurid\EuridRegistrationLimitResponse;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * EURid info registrationLimit (Registration Guidelines Part 2, June 2026, §10.4).
 *
 * @extends AbstractEuridObjectCommand<EuridRegistrationLimitResponse>
 */
final class EuridRegistrationLimitInfo extends AbstractEuridObjectCommand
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
            EuridNamespaces::REGISTRATION_LIMIT,
            'registrar',
            static function (): void {
            },
        );
    }

    public function parseResponse(XmlParser $parser): EuridRegistrationLimitResponse
    {
        return EuridRegistrationLimitResponse::fromXmlParser($parser);
    }
}
