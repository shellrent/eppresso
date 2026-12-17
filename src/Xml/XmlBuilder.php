<?php

declare(strict_types=1);

namespace Eppresso\Xml;

use Eppresso\Xml\Namespace\RfcNamespaces;

/**
 * Helper for building EPP XML documents.
 *
 * Creates the standard EPP <epp> wrapper and <command> element.
 * Commands use this builder to construct their XML payloads.
 *
 * Usage:
 *   $builder = new XmlBuilder();
 *   $command = $builder->getCommandElement();
 *   // append command-specific elements to $command
 *   $xml = $builder->toXml();
 */
final class XmlBuilder
{
    private \DOMDocument $dom;
    private \DOMElement $commandEl;

    public function __construct()
    {
        $this->dom = new \DOMDocument('1.0', 'UTF-8');
        $this->dom->standalone = false;
        $this->dom->formatOutput = false;

        $epp = $this->dom->createElementNS(RfcNamespaces::EPP, 'epp');
        $this->dom->appendChild($epp);

        $epp->setAttributeNS(RfcNamespaces::XMLNS, 'xmlns:xsi', RfcNamespaces::XSI);
        $epp->setAttributeNS(
            RfcNamespaces::XSI,
            'xsi:schemaLocation',
            RfcNamespaces::EPP . ' epp-1.0.xsd',
        );

        $this->commandEl = $this->dom->createElement('command');
        $epp->appendChild($this->commandEl);
    }

    /**
     * Returns the <command> element for appending command-specific child elements.
     */
    public function getCommandElement(): \DOMElement
    {
        return $this->commandEl;
    }

    /**
     * Returns the underlying DOMDocument for creating elements.
     */
    public function getDocument(): \DOMDocument
    {
        return $this->dom;
    }

    /**
     * Appends a <hello> element directly to the <epp> root (not inside <command>).
     * The <hello> command is the only command that sits outside <command>.
     */
    public function appendHello(): void
    {
        /** @var \DOMElement $epp */
        $epp = $this->dom->documentElement;
        // Remove the empty <command> element added in the constructor
        $epp->removeChild($this->commandEl);
        $epp->appendChild($this->dom->createElement('hello'));
    }

    /**
     * Creates an element without namespace whose content is the given text.
     *
     * This and textElementNS() are the only allowed ways to put text in an element:
     * DOMDocument::createElement($name, $value) does not escape "&" and silently creates
     * an empty element. The text is added as a text node, so "& < > \" '" are escaped.
     * An empty value creates an empty element (<name/>).
     *
     * @throws \InvalidArgumentException If the value is not valid UTF-8 or contains characters not allowed by XML 1.0.
     * @throws \RuntimeException         If DOM reports an error while creating the element.
     */
    public static function textElement(\DOMDocument $dom, string $name, string $value): \DOMElement
    {
        self::assertValidText($name, $value);

        return self::withDomErrorsAsExceptions(static function () use ($dom, $name, $value): \DOMElement {
            $element = $dom->createElement($name);
            if ($value !== '') {
                $element->appendChild($dom->createTextNode($value));
            }

            return $element;
        });
    }

    /**
     * Creates a namespaced element whose content is the given text; see textElement().
     *
     * @throws \InvalidArgumentException If the value is not valid UTF-8 or contains characters not allowed by XML 1.0.
     * @throws \RuntimeException         If DOM reports an error while creating the element.
     */
    public static function textElementNS(
        \DOMDocument $dom,
        string $namespace,
        string $qualifiedName,
        string $value,
    ): \DOMElement {
        self::assertValidText($qualifiedName, $value);

        return self::withDomErrorsAsExceptions(
            static function () use ($dom, $namespace, $qualifiedName, $value): \DOMElement {
                $element = $dom->createElementNS($namespace, $qualifiedName);
                if ($value !== '') {
                    $element->appendChild($dom->createTextNode($value));
                }

                return $element;
            },
        );
    }

    /**
     * Serializes the document to an XML string.
     *
     * @throws \RuntimeException If DOM reports an error or the document cannot be serialized.
     */
    public function toXml(): string
    {
        $xml = self::withDomErrorsAsExceptions(fn (): string|false => $this->dom->saveXML());
        if ($xml === false) {
            throw new \RuntimeException('Failed to serialize EPP XML document.');
        }

        return $xml;
    }

    /**
     * Rejects values that would produce a request that is not well-formed: invalid UTF-8 and
     * characters outside the XML 1.0 Char production (e.g. control characters other than tab,
     * line feed and carriage return).
     *
     * @throws \InvalidArgumentException
     */
    private static function assertValidText(string $name, string $value): void
    {
        // With the u modifier, preg_match() returns false when the subject is not valid UTF-8.
        $invalid = preg_match('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', $value);

        if ($invalid === false) {
            throw new \InvalidArgumentException(sprintf('The value of <%s> is not valid UTF-8.', $name));
        }

        if ($invalid === 1) {
            throw new \InvalidArgumentException(
                sprintf('The value of <%s> contains characters that are not allowed in XML 1.0.', $name),
            );
        }
    }

    /**
     * Runs a DOM operation and turns any PHP warning or notice it raises into an exception,
     * so that DOM problems never pass silently.
     *
     * @template T
     * @param \Closure(): T $operation
     * @return T
     * @throws \RuntimeException
     */
    private static function withDomErrorsAsExceptions(\Closure $operation): mixed
    {
        set_error_handler(static function (int $severity, string $message): never {
            throw new \RuntimeException('DOM error while building the EPP XML document: ' . $message);
        });

        try {
            return $operation();
        } finally {
            restore_error_handler();
        }
    }
}
