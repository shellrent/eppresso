<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Model\SecDns\KeyData;
use Eppresso\Response\Eurid\EuridGroupResponse;
use Eppresso\Validator\Eurid\EuridDomainValidator;
use Eppresso\Validator\Eurid\EuridGroupValidator;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * EURid update of a key group (Registration Guidelines Part 2, June 2026, §8.6): the group gets
 * exactly the keys given (no add or remove); an empty list removes them all. The change applies
 * to every domain linked to the group.
 *
 * @extends AbstractEuridObjectCommand<EuridGroupResponse>
 */
final class EuridKeygroupUpdate extends AbstractEuridObjectCommand
{
    /**
     * @param list<KeyData> $keyData 0-4 keys.
     * @throws \InvalidArgumentException If the name or the keys break a rule of §8.6.2.
     */
    public function __construct(
        public readonly string $name,
        public readonly array $keyData = [],
    ) {
        parent::__construct();
        EuridGroupValidator::assertName('key group update', $name);
        EuridDomainValidator::assertKeyData('key group update', $keyData, null);
    }

    public function toXml(): string
    {
        return $this->objectCommand(
            'update',
            EuridNamespaces::KEYGROUP,
            'keygroup',
            function (\DOMDocument $dom, \DOMElement $update): void {
                EuridKeygroupCreate::appendKeyGroup($dom, $update, $this->name, $this->keyData);
            },
        );
    }

    public function parseResponse(XmlParser $parser): EuridGroupResponse
    {
        return EuridGroupResponse::fromXmlParser($parser);
    }
}
