<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Response\Eurid\EuridGroupResponse;
use Eppresso\Validator\Eurid\EuridGroupValidator;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * EURid create of a name server group (Registration Guidelines Part 2, June 2026, §7.3): a
 * name from [a-z0-9.-] and up to 9 name servers.
 *
 * @extends AbstractEuridObjectCommand<EuridGroupResponse>
 */
final class EuridNsgroupCreate extends AbstractEuridObjectCommand
{
    /**
     * @param list<string> $nameservers 0-9 host names.
     * @throws \InvalidArgumentException If the name or the name servers break a rule of §7.3.2.
     */
    public function __construct(
        public readonly string $name,
        public readonly array $nameservers = [],
    ) {
        parent::__construct();
        EuridGroupValidator::assertNewName('name server group create', $name);
        EuridGroupValidator::assertNameservers('name server group create', $nameservers);
    }

    public function toXml(): string
    {
        return $this->objectCommand(
            'create',
            EuridNamespaces::NSGROUP,
            'nsgroup',
            function (\DOMDocument $dom, \DOMElement $create): void {
                self::appendTexts($dom, $create, EuridNamespaces::NSGROUP, 'nsgroup:name', [$this->name]);
                self::appendTexts($dom, $create, EuridNamespaces::NSGROUP, 'nsgroup:ns', $this->nameservers);
            },
        );
    }

    public function parseResponse(XmlParser $parser): EuridGroupResponse
    {
        return EuridGroupResponse::fromXmlParser($parser);
    }
}
