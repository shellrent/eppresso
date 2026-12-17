<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Model\SecDns\KeyData;
use Eppresso\Response\Eurid\EuridGroupResponse;
use Eppresso\Validator\Eurid\EuridDomainValidator;
use Eppresso\Validator\Eurid\EuridGroupValidator;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EURid create of a key group (Registration Guidelines Part 2, June 2026, §8.4): a name from
 * [a-z0-9.-] and up to 4 DNSSEC keys, with the rules of the domain keys (§8.4.2).
 *
 * @extends AbstractEuridObjectCommand<EuridGroupResponse>
 */
final class EuridKeygroupCreate extends AbstractEuridObjectCommand
{
    /**
     * @param list<KeyData> $keyData 0-4 keys.
     * @throws \InvalidArgumentException If the name or the keys break a rule of §8.4.2.
     */
    public function __construct(
        public readonly string $name,
        public readonly array $keyData = [],
    ) {
        parent::__construct();
        EuridGroupValidator::assertNewName('key group create', $name);
        EuridDomainValidator::assertKeyData('key group create', $keyData, null);
    }

    public function toXml(): string
    {
        return $this->objectCommand(
            'create',
            EuridNamespaces::KEYGROUP,
            'keygroup',
            function (\DOMDocument $dom, \DOMElement $create): void {
                self::appendKeyGroup($dom, $create, $this->name, $this->keyData);
            },
        );
    }

    public function parseResponse(XmlParser $parser): EuridGroupResponse
    {
        return EuridGroupResponse::fromXmlParser($parser);
    }

    /**
     * The name and the <keygroup:keyData> of a create or an update, keys without whitespace.
     *
     * @param list<KeyData> $keyData
     * @internal
     */
    public static function appendKeyGroup(\DOMDocument $dom, \DOMElement $parent, string $name, array $keyData): void
    {
        $parent->appendChild(XmlBuilder::textElementNS($dom, EuridNamespaces::KEYGROUP, 'keygroup:name', $name));
        foreach ($keyData as $key) {
            $element = $dom->createElementNS(EuridNamespaces::KEYGROUP, 'keygroup:keyData');
            foreach (
                [
                    'keygroup:flags'    => (string) $key->flags,
                    'keygroup:protocol' => (string) $key->protocol,
                    'keygroup:alg'      => (string) $key->alg,
                    'keygroup:pubKey'   => (string) preg_replace('/\s+/', '', $key->pubKey),
                ] as $child => $value
            ) {
                $element->appendChild(XmlBuilder::textElementNS($dom, EuridNamespaces::KEYGROUP, $child, $value));
            }
            $parent->appendChild($element);
        }
    }
}
