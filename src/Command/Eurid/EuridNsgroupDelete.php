<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Response\Eurid\EuridGroupResponse;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * EURid delete of a name server group (Registration Guidelines Part 2, June 2026, §7.6); a group
 * linked to domains cannot be deleted (2305).
 *
 * @extends AbstractEuridObjectCommand<EuridGroupResponse>
 */
final class EuridNsgroupDelete extends AbstractEuridObjectCommand
{
    public function __construct(public readonly string $name)
    {
        parent::__construct();
    }

    public function toXml(): string
    {
        return $this->objectCommand(
            'delete',
            EuridNamespaces::NSGROUP,
            'nsgroup',
            fn (\DOMDocument $dom, \DOMElement $delete) => self::appendTexts(
                $dom,
                $delete,
                EuridNamespaces::NSGROUP,
                'nsgroup:name',
                [$this->name],
            ),
        );
    }

    public function parseResponse(XmlParser $parser): EuridGroupResponse
    {
        return EuridGroupResponse::fromXmlParser($parser);
    }
}
