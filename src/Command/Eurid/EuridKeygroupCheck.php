<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Response\Eurid\EuridGroupCheckResponse;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * EURid check of key groups (Registration Guidelines Part 2, June 2026, §8.3).
 *
 * @extends AbstractEuridObjectCommand<EuridGroupCheckResponse>
 */
final class EuridKeygroupCheck extends AbstractEuridObjectCommand
{
    /**
     * @param list<string> $names
     * @throws \InvalidArgumentException If no name is given.
     */
    public function __construct(public readonly array $names)
    {
        parent::__construct();
        if ($names === []) {
            throw new \InvalidArgumentException('EURid key group check: at least one name is required.');
        }
    }

    public function isRetrySafe(): bool
    {
        return true;
    }

    public function toXml(): string
    {
        return $this->objectCommand(
            'check',
            EuridNamespaces::KEYGROUP,
            'keygroup',
            fn (\DOMDocument $dom, \DOMElement $check) => self::appendTexts(
                $dom,
                $check,
                EuridNamespaces::KEYGROUP,
                'keygroup:name',
                $this->names,
            ),
        );
    }

    public function parseResponse(XmlParser $parser): EuridGroupCheckResponse
    {
        return EuridGroupCheckResponse::fromXmlParserFor($parser, 'keygroup');
    }
}
