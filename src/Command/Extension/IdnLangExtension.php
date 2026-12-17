<?php

declare(strict_types=1);

namespace Eppresso\Command\Extension;

use Eppresso\Xml\Namespace\VerisignNamespaces;
use Eppresso\Xml\XmlBuilder;

/**
 * Verisign <idnLang:tag>: the language of an IDN domain create (e.g. "POL", "GER"). Verisign
 * requires it for every IDN registration; the valid tags are up to the registry.
 */
final readonly class IdnLangExtension implements RequestExtension
{
    /**
     * @throws \InvalidArgumentException If the tag is not an XML Schema language.
     */
    public function __construct(public string $tag)
    {
        if (preg_match('/^[a-zA-Z]{1,8}(-[a-zA-Z0-9]{1,8})*$/', $tag) !== 1) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a language tag.', $tag));
        }
    }

    public function namespace(): string
    {
        return VerisignNamespaces::IDN_LANG;
    }

    public function appendTo(\DOMDocument $dom, \DOMElement $extension): void
    {
        $extension->appendChild(
            XmlBuilder::textElementNS($dom, VerisignNamespaces::IDN_LANG, 'idnLang:tag', $this->tag),
        );
    }
}
