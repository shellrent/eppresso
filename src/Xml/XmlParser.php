<?php

declare(strict_types=1);

namespace Eppresso\Xml;

use Eppresso\Exception\EppParseException;
use Eppresso\Model\It\ItWrongValue;
use Eppresso\Response\EppResult;
use Eppresso\Response\ResultValue;
use Eppresso\Response\UnhandledNamespace;
use Eppresso\Xml\Namespace\ItNamespaces;
use Eppresso\Xml\Namespace\RfcNamespaces;

/**
 * Parses an EPP XML response string and exposes typed accessors.
 *
 * Handles standard EPP result codes, messages, transaction IDs, and
 * the Registro.it-specific extepp:reasonCode extension.
 */
final class XmlParser
{
    private \DOMDocument $dom;
    private \DOMXPath $xpath;

    /**
     * @throws EppParseException If the XML is malformed or cannot be loaded.
     */
    public function __construct(string $xml)
    {
        $this->dom = new \DOMDocument();

        // DOMDocument::loadXML() throws a ValueError on an empty string, e.g. an empty HTTP body.
        if (trim($xml) === '') {
            throw new EppParseException('Failed to parse EPP XML response: the response is empty');
        }

        $previous = libxml_use_internal_errors(true);
        $loaded = $this->dom->loadXML($xml);
        $errors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded || $errors !== []) {
            $message = $errors !== []
                ? implode('; ', array_map(fn (\LibXMLError $e) => trim($e->message), $errors))
                : 'Unknown XML parse error';
            throw new EppParseException('Failed to parse EPP XML response: ' . $message);
        }

        $this->xpath = new \DOMXPath($this->dom);
        $this->xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $this->xpath->registerNamespace('contact', RfcNamespaces::CONTACT);
        $this->xpath->registerNamespace('domain', RfcNamespaces::DOMAIN);
        $this->xpath->registerNamespace('host', RfcNamespaces::HOST);
        $this->xpath->registerNamespace('rgp', RfcNamespaces::RGP);
        $this->xpath->registerNamespace('secDNS', RfcNamespaces::SEC_DNS);
        $this->xpath->registerNamespace('fee', RfcNamespaces::FEE);
        $this->xpath->registerNamespace('loginSec', RfcNamespaces::LOGIN_SEC);
        $this->xpath->registerNamespace('launch', RfcNamespaces::LAUNCH);
        $this->xpath->registerNamespace('extepp', ItNamespaces::EXTEPP);
        $this->xpath->registerNamespace('extcon', ItNamespaces::EXTCON);
        $this->xpath->registerNamespace('extdom', ItNamespaces::EXTDOM);
    }

    /**
     * Returns the EPP result code from the <result code="..."> attribute.
     *
     * @throws EppParseException If no result code is found.
     */
    public function getResultCode(): int
    {
        $node = $this->queryFirst('//epp:response/epp:result[@code]');
        if ($node === null) {
            throw new EppParseException('No <result> element found in EPP response.');
        }

        return (int) $node->getAttribute('code');
    }

    /**
     * Returns the human-readable result message from <result><msg>.
     */
    public function getResultMsg(): string
    {
        $node = $this->queryFirst('//epp:response/epp:result/epp:msg');
        return $node !== null ? trim($node->textContent) : '';
    }

    /**
     * Returns the <reason> text from the first <extValue>, if present.
     * This is the standard EPP reason for errors.
     */
    public function getReason(): ?string
    {
        $node = $this->queryFirst('//epp:response/epp:result/epp:extValue/epp:reason');
        if ($node === null) {
            return null;
        }

        $text = trim($node->textContent);
        return $text !== '' ? $text : null;
    }

    /**
     * Returns the Registro.it reasonCode from <extepp:reasonCode>, if present.
     * Only applicable to Registro.it (.it) EPP responses.
     */
    public function getItReasonCode(): ?int
    {
        $node = $this->queryFirst('//extepp:reasonCode');
        if ($node === null) {
            return null;
        }

        $text = trim($node->textContent);
        return $text !== '' ? (int) $text : null;
    }

    /**
     * Returns every <result> of the response, with its <value> and <extValue> elements. The first
     * one is also available through getResultCode(), getResultMsg() and getReason().
     *
     * @return list<EppResult>
     */
    public function getResults(): array
    {
        $results = [];
        $nodes   = $this->xpath->query('//epp:response/epp:result[@code]');

        foreach ($nodes !== false ? $nodes : [] as $result) {
            if (!$result instanceof \DOMElement) {
                continue;
            }

            $values = [];
            foreach ($result->childNodes as $child) {
                if (!$child instanceof \DOMElement || $child->namespaceURI !== RfcNamespaces::EPP) {
                    continue;
                }

                if ($child->localName === 'value') {
                    $values[] = new ResultValue($this->innerXml($child));
                } elseif ($child->localName === 'extValue') {
                    $value    = $this->queryFirstIn('epp:value', $child);
                    $reason   = $this->queryFirstIn('epp:reason', $child);
                    $values[] = new ResultValue(
                        $value !== null ? $this->innerXml($value) : null,
                        $reason !== null ? trim($reason->textContent) : null,
                    );
                }
            }

            $msg       = $this->queryFirstIn('epp:msg', $result);
            $results[] = new EppResult(
                (int) $result->getAttribute('code'),
                $msg !== null ? trim($msg->textContent) : '',
                $values,
            );
        }

        return $results;
    }

    /**
     * Returns the Registro.it extepp:wrongValue (element, namespace and value of the request that
     * caused the error), if present.
     */
    public function getItWrongValue(): ?ItWrongValue
    {
        $node = $this->queryFirst('//epp:response/epp:result//extepp:wrongValue');
        if ($node === null) {
            return null;
        }

        return new ItWrongValue(
            $this->optionalText('extepp:element', $node) ?? '',
            preg_replace('/\s+/', '', $this->optionalText('extepp:namespace', $node) ?? '') ?? '',
            $this->optionalText('extepp:value', $node) ?? '',
        );
    }

    /**
     * The data that a successful response moved into <extValue> because its namespace was not
     * declared at login (RFC 9038): one entry per element of each <value>. Error responses use
     * <extValue> for the elements that caused the error, so they have none.
     *
     * @return list<UnhandledNamespace>
     */
    public function getUnhandledNamespaces(): array
    {
        $unhandled = [];
        $nodes     = $this->xpath->query('//epp:response/epp:result[@code < 2000]/epp:extValue');

        foreach ($nodes !== false ? $nodes : [] as $extValue) {
            if (!$extValue instanceof \DOMElement) {
                continue;
            }

            $value  = $this->queryFirstIn('epp:value', $extValue);
            $reason = $this->queryFirstIn('epp:reason', $extValue);
            foreach ($value !== null ? $value->childNodes : [] as $child) {
                $namespace = $child instanceof \DOMElement ? $child->namespaceURI : null;
                if ($child instanceof \DOMElement && $namespace !== null && $namespace !== RfcNamespaces::EPP) {
                    $unhandled[] = new UnhandledNamespace(
                        $namespace,
                        $child,
                        $reason !== null ? trim((string) preg_replace('/\s+/', ' ', $reason->textContent)) : null,
                    );
                }
            }
        }

        return $unhandled;
    }

    /**
     * Returns the client transaction ID (<clTRID>) from the response, if present.
     */
    public function getClTRID(): ?string
    {
        $node = $this->queryFirst('//epp:response/epp:trID/epp:clTRID');
        if ($node === null) {
            return null;
        }

        $text = trim($node->textContent);
        return $text !== '' ? $text : null;
    }

    /**
     * Returns the server transaction ID (<svTRID>) from the response, if present.
     */
    public function getSvTRID(): ?string
    {
        $node = $this->queryFirst('//epp:response/epp:trID/epp:svTRID');
        if ($node === null) {
            return null;
        }

        $text = trim($node->textContent);
        return $text !== '' ? $text : null;
    }

    /**
     * Returns true if the result code indicates success (code < 2000).
     *
     * @throws EppParseException If no result code is found.
     */
    public function isSuccess(): bool
    {
        return $this->getResultCode() < 2000;
    }

    /**
     * Returns the <resData> element from the response, if present.
     */
    public function getResData(): ?\DOMElement
    {
        return $this->queryFirst('//epp:response/epp:resData');
    }

    /**
     * Returns true if a <resData> element is present in the response.
     */
    public function hasResData(): bool
    {
        return $this->getResData() !== null;
    }

    /**
     * Returns the first child element of <resData> matching the given local name and namespace URI.
     */
    public function getResDataElement(string $localName, string $namespace): ?\DOMElement
    {
        $resData = $this->getResData();
        if ($resData === null) {
            return null;
        }

        foreach ($resData->childNodes as $child) {
            if (
                $child instanceof \DOMElement
                && $child->localName === $localName
                && $child->namespaceURI === $namespace
            ) {
                return $child;
            }
        }

        return null;
    }

    /**
     * Returns the <extension> element from the response, if present.
     */
    public function getExtension(): ?\DOMElement
    {
        return $this->queryFirst('//epp:response/epp:extension');
    }

    /**
     * Returns true if an <extension> element is present in the response.
     */
    public function hasExtension(): bool
    {
        return $this->getExtension() !== null;
    }

    /**
     * Resolves a namespace prefix to its URI by querying the document.
     * Returns null if the prefix is not declared in the document.
     */
    public function getNamespaceUri(string $prefix): ?string
    {
        $nodes = $this->xpath->query('//namespace::' . $prefix);
        if ($nodes === false || $nodes->length === 0) {
            return null;
        }

        $value = $nodes->item(0)?->nodeValue;
        return ($value !== null && $value !== '') ? $value : null;
    }

    /**
     * Returns the XPath evaluator for custom queries by response parsers.
     */
    public function getXPath(): \DOMXPath
    {
        return $this->xpath;
    }

    /**
     * Returns the underlying DOMDocument for advanced access.
     */
    public function getDocument(): \DOMDocument
    {
        return $this->dom;
    }

    /**
     * Returns the trimmed text of a mandatory element.
     *
     * @param string         $query   XPath query, relative to $context when given.
     * @param string         $field   Name used in the error, e.g. "domain:name".
     * @throws EppParseException If the element is missing or empty.
     */
    public function requiredText(string $query, string $field, ?\DOMNode $context = null): string
    {
        $text = $this->optionalText($query, $context);
        if ($text === null) {
            throw $this->fieldException(sprintf('Missing required field %s', $field), $field);
        }

        return $text;
    }

    /**
     * Returns the trimmed text of an optional element or attribute, or null when it is missing or
     * empty.
     */
    public function optionalText(string $query, ?\DOMNode $context = null): ?string
    {
        $nodes = $this->xpath->query($query, $context);
        $node  = $nodes !== false ? $nodes->item(0) : null;
        if (!$node instanceof \DOMElement && !$node instanceof \DOMAttr) {
            return null;
        }

        $text = trim($node->textContent);
        return $text !== '' ? $text : null;
    }

    /**
     * Returns the date of a mandatory element.
     *
     * @throws EppParseException If the element is missing or is not a valid date.
     */
    public function requiredDate(string $query, string $field, ?\DOMNode $context = null): \DateTimeImmutable
    {
        return $this->parseDate($this->requiredText($query, $field, $context), $field);
    }

    /**
     * Returns the date of an optional element, or null when it is missing.
     *
     * @throws EppParseException If the element is present but is not a valid date.
     */
    public function optionalDate(string $query, string $field, ?\DOMNode $context = null): ?\DateTimeImmutable
    {
        $text = $this->optionalText($query, $context);
        return $text !== null ? $this->parseDate($text, $field) : null;
    }

    /**
     * Converts a value of the response to a backed enum.
     *
     * @template T of \BackedEnum
     * @param class-string<T> $enum
     * @return T
     * @throws EppParseException If the value is not a case of the enum.
     */
    public function parseEnum(string $enum, string $value, string $field): \BackedEnum
    {
        $case = $enum::tryFrom($value);
        if ($case === null) {
            throw $this->fieldException(sprintf('Unexpected value "%s" for %s', $value, $field), $field, $value);
        }

        return $case;
    }

    /**
     * Builds an EppParseException with the result code and transaction IDs of this response.
     */
    public function fieldException(
        string $message,
        string $field,
        ?string $value = null,
        ?\Throwable $previous = null,
    ): EppParseException {
        $resultNode = $this->queryFirst('//epp:response/epp:result[@code]');
        $resultCode = $resultNode !== null ? (int) $resultNode->getAttribute('code') : null;
        $clTRID     = $this->getClTRID();
        $svTRID     = $this->getSvTRID();

        $context = array_filter([
            $resultCode !== null ? 'result code ' . $resultCode : null,
            $clTRID !== null ? 'clTRID ' . $clTRID : null,
            $svTRID !== null ? 'svTRID ' . $svTRID : null,
        ]);
        if ($context !== []) {
            $message .= ' (' . implode(', ', $context) . ')';
        }

        return new EppParseException(
            $message . '.',
            $previous,
            field: $field,
            value: $value,
            resultCode: $resultCode,
            clTRID: $clTRID,
            svTRID: $svTRID,
        );
    }

    /**
     * @throws EppParseException
     */
    private function parseDate(string $text, string $field): \DateTimeImmutable
    {
        try {
            return new \DateTimeImmutable($text);
        } catch (\Exception $e) {
            throw $this->fieldException(sprintf('Invalid date "%s" for %s', $text, $field), $field, $text, $e);
        }
    }

    /**
     * The serialized children of $element, trimmed.
     */
    private function innerXml(\DOMElement $element): string
    {
        $xml = '';
        foreach ($element->childNodes as $child) {
            $xml .= $this->dom->saveXML($child);
        }

        return trim($xml);
    }

    private function queryFirstIn(string $query, \DOMElement $context): ?\DOMElement
    {
        $nodes = $this->xpath->query($query, $context);
        $node  = $nodes !== false ? $nodes->item(0) : null;

        return $node instanceof \DOMElement ? $node : null;
    }

    /**
     * Runs an XPath query and returns the first result as a DOMElement, or null.
     */
    private function queryFirst(string $query): ?\DOMElement
    {
        $nodes = $this->xpath->query($query);
        if ($nodes === false) {
            return null;
        }
        $node = $nodes->item(0);
        return $node instanceof \DOMElement ? $node : null;
    }
}
