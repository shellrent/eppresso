<?php

declare(strict_types=1);

namespace Eppresso\Command\Extension;

use Eppresso\Xml\Namespace\VerisignNamespaces;
use Eppresso\Xml\XmlBuilder;

/**
 * Verisign <namestoreExt:namestoreExt>: the sub-product (logical registry) a command is for, e.g.
 * dotCOM or dotNET. The Verisign profile adds it to every object command.
 */
final readonly class NamestoreExtension implements RequestExtension
{
    /**
     * @throws \InvalidArgumentException If the sub-product is not a token of 1 to 64 characters.
     */
    public function __construct(public string $subProduct)
    {
        if (preg_match('/^\S(?:\S| (?! ))*$/', $subProduct) !== 1 || strlen($subProduct) > 64) {
            throw new \InvalidArgumentException(sprintf(
                'The Verisign sub-product must be a token of 1 to 64 characters, "%s" given.',
                $subProduct,
            ));
        }
    }

    /**
     * The sub-product of a TLD, as Verisign names them: "com" gives "dotCOM".
     *
     * @throws \InvalidArgumentException If the TLD is empty.
     */
    public static function forTld(string $tld): self
    {
        return new self('dot' . strtoupper(trim($tld, '.')));
    }

    public function namespace(): string
    {
        return VerisignNamespaces::NAMESTORE_EXT;
    }

    public function appendTo(\DOMDocument $dom, \DOMElement $extension): void
    {
        $ns = VerisignNamespaces::NAMESTORE_EXT;
        $extension->appendChild($dom->createElementNS($ns, 'namestoreExt:namestoreExt'))
            ->appendChild(XmlBuilder::textElementNS($dom, $ns, 'namestoreExt:subProduct', $this->subProduct));
    }
}
