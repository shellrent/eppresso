<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Response\Eurid\EuridGroupResponse;
use Eppresso\Validator\Eurid\EuridGroupValidator;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * EURid update of a name server group (Registration Guidelines Part 2, June 2026, §7.5): the
 * group gets exactly the name servers given (no add or remove); an empty list removes them all.
 *
 * @extends AbstractEuridObjectCommand<EuridGroupResponse>
 */
final class EuridNsgroupUpdate extends AbstractEuridObjectCommand
{
    /**
     * @param list<string> $nameservers 0-9 host names.
     * @throws \InvalidArgumentException If the name or the name servers break a rule of §7.5.2.
     */
    public function __construct(
        public readonly string $name,
        public readonly array $nameservers = [],
    ) {
        parent::__construct();
        EuridGroupValidator::assertName('name server group update', $name);
        EuridGroupValidator::assertNameservers('name server group update', $nameservers);
    }

    public function toXml(): string
    {
        return $this->objectCommand(
            'update',
            EuridNamespaces::NSGROUP,
            'nsgroup',
            function (\DOMDocument $dom, \DOMElement $update): void {
                self::appendTexts($dom, $update, EuridNamespaces::NSGROUP, 'nsgroup:name', [$this->name]);
                self::appendTexts($dom, $update, EuridNamespaces::NSGROUP, 'nsgroup:ns', $this->nameservers);
            },
        );
    }

    public function parseResponse(XmlParser $parser): EuridGroupResponse
    {
        return EuridGroupResponse::fromXmlParser($parser);
    }
}
