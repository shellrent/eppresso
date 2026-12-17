<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Response\Eurid\EuridKeygroupInfoResponse;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EURid info of a key group (Registration Guidelines Part 2, June 2026, §8.5); the
 * transfer code of a domain using it reads a group of another Registrar.
 *
 * @extends AbstractEuridObjectCommand<EuridKeygroupInfoResponse>
 */
final class EuridKeygroupInfo extends AbstractEuridObjectCommand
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
            EuridNamespaces::KEYGROUP,
            'keygroup',
            function (\DOMDocument $dom, \DOMElement $info): void {
                self::appendTexts($dom, $info, EuridNamespaces::KEYGROUP, 'keygroup:name', [$this->name]);
                if ($this->authInfo !== null) {
                    $authInfo = $dom->createElementNS(EuridNamespaces::KEYGROUP, 'keygroup:authInfo');
                    $authInfo->appendChild(
                        XmlBuilder::textElementNS($dom, EuridNamespaces::KEYGROUP, 'keygroup:pw', $this->authInfo),
                    );
                    $info->appendChild($authInfo);
                }
            },
        );
    }

    public function parseResponse(XmlParser $parser): EuridKeygroupInfoResponse
    {
        return EuridKeygroupInfoResponse::fromXmlParser($parser);
    }
}
