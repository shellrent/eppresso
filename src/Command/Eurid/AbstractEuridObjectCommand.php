<?php

declare(strict_types=1);

namespace Eppresso\Command\Eurid;

use Eppresso\Command\AbstractCommand;
use Eppresso\Response\ResponseInterface;
use Eppresso\Xml\XmlBuilder;

/**
 * Base of the commands on the EURid-specific objects (registrar data, DNS quality, DNSSEC
 * eligibility, name server groups, key groups): <verb><prefix:verb>...</prefix:verb></verb>.
 *
 * @template-covariant TResponse of ResponseInterface
 * @extends AbstractCommand<TResponse>
 */
abstract class AbstractEuridObjectCommand extends AbstractCommand
{
    /**
     * @param \Closure(\DOMDocument, \DOMElement): void $fill Appends the children of <prefix:verb>.
     */
    protected function objectCommand(string $verb, string $namespace, string $prefix, \Closure $fill): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $object = $dom->createElementNS($namespace, $prefix . ':' . $verb);
        $command->appendChild($dom->createElement($verb))->appendChild($object);
        $fill($dom, $object);

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    /**
     * Appends one <prefix:$name> text element per value.
     *
     * @param list<string> $values
     */
    protected static function appendTexts(
        \DOMDocument $dom,
        \DOMElement $parent,
        string $namespace,
        string $name,
        array $values,
    ): void {
        foreach ($values as $value) {
            $parent->appendChild(XmlBuilder::textElementNS($dom, $namespace, $name, $value));
        }
    }
}
