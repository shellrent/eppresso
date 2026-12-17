<?php

declare(strict_types=1);

namespace Eppresso\Log;

use Eppresso\Model\It\ItWrongValue;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\Namespace\ItNamespaces;
use Eppresso\Xml\Namespace\RfcNamespaces;

/**
 * Removes secrets, and optionally personal data, from everything the EPP clients log.
 *
 * Always redacted: the content of every pw, newPW and authInfo element in any namespace
 * (login and loginSec passwords, authInfo of domains and contacts), the Authorization, Cookie
 * and Set-Cookie headers, and the user info of URLs.
 *
 * With $maskPersonalData, also the personal data of contacts in the XML (name, organization,
 * address, phone, fax, email, Registro.it regCode, EURid VAT and WHOIS email) and the value of a
 * Registro.it wrongValue. XML that cannot be parsed is then left out of the log, because its
 * personal data cannot be found reliably.
 */
final readonly class Redactor
{
    public const string REDACTED = '[redacted]';
    public const string MASKED   = '[masked]';

    /** Local names of the secret elements, in any namespace. */
    private const array SECRET_ELEMENTS = ['pw', 'newpw', 'authinfo'];

    /** Personal data elements, by namespace. */
    private const array PERSONAL_ELEMENTS = [
        RfcNamespaces::CONTACT        => ['name', 'org', 'street', 'city', 'sp', 'pc', 'voice', 'fax', 'email'],
        ItNamespaces::EXTCON          => ['regCode'],
        ItNamespaces::EXTEPP          => ['value'],
        EuridNamespaces::CONTACT_EXT  => ['vat', 'whoisEmail'],
    ];

    private const array SECRET_HEADERS = ['authorization', 'proxy-authorization', 'cookie', 'set-cookie'];

    public function __construct(
        public bool $maskPersonalData = false,
    ) {
    }

    /**
     * Redacts an XML document (a request or a response).
     */
    public function xml(string $xml): string
    {
        $dom      = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded   = $xml !== '' && $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded || $dom->documentElement === null) {
            return $this->maskPersonalData
                ? sprintf('[%d bytes of unparsable content left out]', strlen($xml))
                : $this->text($xml);
        }

        foreach ((new \DOMXPath($dom))->query('//*') ?: [] as $element) {
            if (!$element instanceof \DOMElement) {
                continue;
            }

            if (in_array(strtolower((string) $element->localName), self::SECRET_ELEMENTS, true)) {
                $this->replaceContent($element, self::REDACTED);
            } elseif ($this->maskPersonalData && $this->isPersonal($element)) {
                $this->replaceContent($element, self::MASKED);
            }
        }

        $redacted = $dom->saveXML($dom->documentElement);

        return $redacted !== false ? $redacted : $this->text($xml);
    }

    /**
     * Redacts free text that may contain XML fragments, such as an error message or an HTTP
     * error body: the content of pw, newPW and authInfo elements with any prefix.
     */
    public function text(string $text): string
    {
        // An empty element such as <contact:pw/> is not an opening tag and must not start a match.
        $redacted = preg_replace(
            '~(<(?:[A-Za-z_][\w.-]*:)?(pw|newPW|authInfo)\b[^>]*(?<!/)>)(.*?)(</(?:[A-Za-z_][\w.-]*:)?\2\s*>)~is',
            '$1' . self::REDACTED . '$4',
            $text,
        );

        return $redacted ?? self::REDACTED;
    }

    /**
     * Flattens and redacts HTTP headers.
     *
     * @param array<array-key, string|array<string>> $headers Header values by name, as PSR-7 getHeaders() returns them.
     * @return array<string, string>
     */
    public function headers(array $headers): array
    {
        $redacted = [];
        foreach ($headers as $name => $values) {
            // PHP stores numeric header names as int array keys.
            $name  = (string) $name;
            $value = is_array($values) ? implode(', ', $values) : $values;

            $redacted[$name] = in_array(strtolower($name), self::SECRET_HEADERS, true)
                ? self::REDACTED
                : $this->text($value);
        }

        return $redacted;
    }

    /**
     * A URL without user info, for the endpoint in the log context.
     */
    public function url(string $url): string
    {
        return preg_replace('~^([a-z][a-z0-9+.-]*://)[^/@]*@~i', '$1', $url) ?? $url;
    }

    /**
     * "element {namespace} = value", with the value redacted for passwords and masked with
     * $maskPersonalData.
     */
    public function wrongValue(ItWrongValue $wrongValue): string
    {
        $value = match (true) {
            in_array(strtolower($wrongValue->element), self::SECRET_ELEMENTS, true) => self::REDACTED,
            $this->maskPersonalData                                                => self::MASKED,
            default                                                                 => $wrongValue->value,
        };

        return sprintf('%s {%s} = %s', $wrongValue->element, $wrongValue->namespace, $value);
    }

    private function isPersonal(\DOMElement $element): bool
    {
        $names = self::PERSONAL_ELEMENTS[(string) $element->namespaceURI] ?? [];

        return in_array($element->localName, $names, true);
    }

    private function replaceContent(\DOMElement $element, string $replacement): void
    {
        if (!$element->hasChildNodes()) {
            return; // <pw/>: nothing to hide
        }

        while ($element->firstChild !== null) {
            $element->removeChild($element->firstChild);
        }
        $element->appendChild(new \DOMText($replacement));
    }
}
