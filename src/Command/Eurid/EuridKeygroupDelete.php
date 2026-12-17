<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Response\Eurid\EuridGroupResponse;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * EURid delete of a key group (Registration Guidelines Part 2, June 2026, §8.7); a group
 * linked to domains cannot be deleted (2305).
 *
 * @extends AbstractEuridObjectCommand<EuridGroupResponse>
 */
final class EuridKeygroupDelete extends AbstractEuridObjectCommand
{
    public function __construct(public readonly string $name)
    {
        parent::__construct();
    }

    public function toXml(): string
    {
        return $this->objectCommand(
            'delete',
            EuridNamespaces::KEYGROUP,
            'keygroup',
            fn (\DOMDocument $dom, \DOMElement $delete) => self::appendTexts(
                $dom,
                $delete,
                EuridNamespaces::KEYGROUP,
                'keygroup:name',
                [$this->name],
            ),
        );
    }

    public function parseResponse(XmlParser $parser): EuridGroupResponse
    {
        return EuridGroupResponse::fromXmlParser($parser);
    }
}
