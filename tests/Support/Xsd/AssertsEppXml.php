<?php

declare(strict_types=1);

namespace Eppresso\Tests\Support\Xsd;

use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\Assert;

/**
 * Assertions on EPP XML: schema validation and canonical comparison with fixtures.
 */
trait AssertsEppXml
{
    /**
     * Asserts that an EPP message is valid against the root schema of a registry profile.
     */
    public static function assertValidEppXml(
        string $xml,
        EppSchema $schema = EppSchema::Rfc,
        string $message = '',
    ): void {
        $errors = self::eppSchemaErrors($xml, $schema);

        Assert::assertSame(
            [],
            $errors,
            ($message !== '' ? $message . "\n" : '')
            . 'EPP XML is not valid against ' . $schema->value . ":\n- " . implode("\n- ", $errors)
            . "\n\n" . $xml,
        );
    }

    /**
     * Asserts that a generated EPP message matches a fixture once both are canonicalized.
     *
     * Exclusive C14N makes the comparison independent of formatting, attribute order and
     * where namespaces are declared. The clTRID, which is random, and xsi:schemaLocation,
     * which is only a validation hint, are removed from both.
     */
    public static function assertEppXmlMatchesFixture(string $fixturePath, string $xml, string $message = ''): void
    {
        $fixture = file_get_contents($fixturePath);
        Assert::assertIsString($fixture, 'Cannot read fixture ' . $fixturePath);

        Assert::assertSame(
            self::canonicalEppXml($fixture),
            self::canonicalEppXml($xml),
            $message !== '' ? $message : 'Generated XML differs from ' . basename($fixturePath),
        );
    }

    /**
     * @return list<string> Readable libxml errors; empty when the message is valid.
     */
    private static function eppSchemaErrors(string $xml, EppSchema $schema): array
    {
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();

        try {
            $document = new \DOMDocument();
            if (!$document->loadXML($xml, LIBXML_NONET)) {
                return self::formatLibxmlErrors('XML is not well-formed');
            }

            libxml_clear_errors();
            if ($document->schemaValidate($schema->path())) {
                return [];
            }

            return self::formatLibxmlErrors('Schema validation failed');
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    /**
     * @return list<string>
     */
    private static function formatLibxmlErrors(string $fallback): array
    {
        $errors = array_map(
            static fn (\LibXMLError $error): string => sprintf('line %d: %s', $error->line, trim($error->message)),
            libxml_get_errors(),
        );

        return $errors !== [] ? $errors : [$fallback];
    }

    private static function canonicalEppXml(string $xml): string
    {
        $document = new \DOMDocument();
        $document->preserveWhiteSpace = false;
        Assert::assertTrue($document->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS), 'XML is not well-formed');

        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);
        $xpath->registerNamespace('xsi', RfcNamespaces::XSI);
        foreach (iterator_to_array($xpath->query('//epp:clTRID') ?: []) as $node) {
            if ($node instanceof \DOMElement) {
                $node->parentNode?->removeChild($node);
            }
        }

        // A public key (secDNS, EURid keygroup) and a signed mark (SMD) are base64: whitespace is not
        // significant (the EURid examples wrap keys over several lines, and EURid removes the spaces,
        // §6.3.2; the .it.com and RFC 8334 examples wrap the SMD).
        $base64 = '//*[local-name()="pubKey" or local-name()="encodedSignedMark"]';
        foreach (iterator_to_array($xpath->query($base64) ?: []) as $node) {
            if ($node instanceof \DOMElement) {
                $node->textContent = (string) preg_replace('/\s+/', '', $node->textContent);
            }
        }

        // xsi:schemaLocation is a validation hint, not protocol content.
        foreach (iterator_to_array($xpath->query('//*[@xsi:schemaLocation]') ?: []) as $element) {
            if ($element instanceof \DOMElement) {
                $element->removeAttributeNS(RfcNamespaces::XSI, 'schemaLocation');
            }
        }

        $canonical = $document->documentElement?->C14N(true);
        Assert::assertIsString($canonical, 'Cannot canonicalize XML');

        return $canonical;
    }
}
