<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Response\Eurid\EuridNsgroupInfoResponse;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EURid info of a name server group (Registration Guidelines Part 2, June 2026, §7.4); the
 * transfer code of a domain using it reads a group of another Registrar.
 *
 * @extends AbstractEuridObjectCommand<EuridNsgroupInfoResponse>
 */
final class EuridNsgroupInfo extends AbstractEuridObjectCommand
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $authInfo = null,
    ) {
        parent::__construct();
    }

    public function isRetrySafe(): bool
    {
        return true;
    }

    public function toXml(): string
    {
        return $this->objectCommand(
            'info',
            EuridNamespaces::NSGROUP,
            'nsgroup',
            function (\DOMDocument $dom, \DOMElement $info): void {
                self::appendTexts($dom, $info, EuridNamespaces::NSGROUP, 'nsgroup:name', [$this->name]);
                if ($this->authInfo !== null) {
                    $authInfo = $dom->createElementNS(EuridNamespaces::NSGROUP, 'nsgroup:authInfo');
                    $authInfo->appendChild(
                        XmlBuilder::textElementNS($dom, EuridNamespaces::NSGROUP, 'nsgroup:pw', $this->authInfo),
                    );
                    $info->appendChild($authInfo);
                }
            },
        );
    }

    public function parseResponse(XmlParser $parser): EuridNsgroupInfoResponse
    {
        return EuridNsgroupInfoResponse::fromXmlParser($parser);
    }
}
