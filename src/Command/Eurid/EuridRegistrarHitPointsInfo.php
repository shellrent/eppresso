<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Response\Eurid\EuridHitPointsResponse;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * EURid info registrarHitPoints (Registration Guidelines Part 2, June 2026, §10.3).
 *
 * @extends AbstractEuridObjectCommand<EuridHitPointsResponse>
 */
final class EuridRegistrarHitPointsInfo extends AbstractEuridObjectCommand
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
            EuridNamespaces::REGISTRAR_HIT_POINTS,
            'registrar',
            static function (): void {
            },
        );
    }

    public function parseResponse(XmlParser $parser): EuridHitPointsResponse
    {
        return EuridHitPointsResponse::fromXmlParser($parser);
    }
}
