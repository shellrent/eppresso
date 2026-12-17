<?php

declare(strict_types=1);

namespace Eppresso\Response\Session;

use Eppresso\Exception\EppParseException;
use Eppresso\Xml\Namespace\RfcNamespaces;

/**
 * Parsed EPP <greeting> response (RFC 5730 §2.4).
 *
 * A greeting is sent by the server immediately upon connection and in
 * response to a <hello> command.  It contains no <result> element, so
 * it must be parsed with a raw DOMDocument rather than through XmlParser.
 */
readonly class GreetingResponse
{
    /**
     * @param string[]     $versions EPP version strings declared by the server.
     * @param string[]     $langs    Language tags declared by the server.
     * @param string[]     $objURIs  Object namespace URIs declared by the server.
     * @param string[]     $extURIs  Extension namespace URIs declared by the server.
     */
    public function __construct(
        public string $svID,
        public \DateTimeImmutable $svDate,
        public array $versions,
        public array $langs,
        public array $objURIs,
        public array $extURIs,
        public DcpResponse $dcp,
    ) {
    }

    /**
     * Parses an EPP greeting XML string into a GreetingResponse object.
     *
     * @throws EppParseException If the XML is malformed or missing required elements.
     */
    public static function fromXml(string $xml): self
    {
        $dom = new \DOMDocument();

        $previous = libxml_use_internal_errors(true);
        $loaded   = $dom->loadXML($xml);
        $errors   = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded || $errors !== []) {
            $message = $errors !== []
                ? implode('; ', array_map(fn (\LibXMLError $e) => trim($e->message), $errors))
                : 'Unknown XML parse error';
            throw new EppParseException('Failed to parse EPP greeting XML: ' . $message);
        }

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);

        $svID       = self::text($xpath, '//epp:greeting/epp:svID');
        $svDateText = self::text($xpath, '//epp:greeting/epp:svDate');
        $svDate     = self::parseDate($svDateText);
        if ($svDate === null) {
            throw new EppParseException(
                $svDateText === ''
                    ? 'Missing required field svDate in EPP greeting.'
                    : sprintf('Invalid date "%s" for svDate in EPP greeting.', $svDateText),
                field: 'svDate',
                value: $svDateText !== '' ? $svDateText : null,
            );
        }

        $versions = self::textList($xpath, '//epp:greeting/epp:svcMenu/epp:version');
        $langs    = self::textList($xpath, '//epp:greeting/epp:svcMenu/epp:lang');
        $objURIs  = self::textList($xpath, '//epp:greeting/epp:svcMenu/epp:objURI');
        $extURIs  = self::textList($xpath, '//epp:greeting/epp:svcMenu/epp:svcExtension/epp:extURI');

        $dcp = self::parseDcp($xpath);

        return new self(
            svID:     $svID,
            svDate:   $svDate,
            versions: $versions,
            langs:    $langs,
            objURIs:  $objURIs,
            extURIs:  $extURIs,
            dcp:      $dcp,
        );
    }

    private static function parseDcp(\DOMXPath $xpath): DcpResponse
    {
        // Access: first child element name of <dcp><access>
        $access = '';
        $accessNodes = $xpath->query('//epp:greeting/epp:dcp/epp:access/*');
        if ($accessNodes !== false && $accessNodes->length > 0) {
            $node = $accessNodes->item(0);
            if ($node instanceof \DOMElement) {
                $access = $node->localName ?? '';
            }
        }

        // Statements
        $statements     = [];
        $statementNodes = $xpath->query('//epp:greeting/epp:dcp/epp:statement');

        if ($statementNodes !== false) {
            foreach ($statementNodes as $stNode) {
                if (!($stNode instanceof \DOMElement)) {
                    continue;
                }

                $purposes = self::childElementNames($xpath, 'epp:purpose/*', $stNode);
                $recipients = self::childElementNames($xpath, 'epp:recipient/*', $stNode);

                $retention = '';
                $retNodes  = $xpath->query('epp:retention/*', $stNode);
                if ($retNodes !== false && $retNodes->length > 0) {
                    $retNode = $retNodes->item(0);
                    if ($retNode instanceof \DOMElement) {
                        $retention = $retNode->localName ?? '';
                    }
                }

                $statements[] = new DcpStatement(
                    purposes:   $purposes,
                    recipients: $recipients,
                    retention:  $retention,
                );
            }
        }

        // Optional expiry
        $expiry      = null;
        $expiryNodes = $xpath->query('//epp:greeting/epp:dcp/epp:expiry/*');
        if ($expiryNodes !== false && $expiryNodes->length > 0) {
            $node = $expiryNodes->item(0);
            if ($node instanceof \DOMElement) {
                $expiry = trim($node->textContent);
            }
        }

        return new DcpResponse(
            access:     $access,
            statements: $statements,
            expiry:     $expiry !== '' ? $expiry : null,
        );
    }

    /** @return string[] */
    private static function childElementNames(\DOMXPath $xpath, string $query, \DOMElement $context): array
    {
        $names = [];
        $nodes = $xpath->query($query, $context);
        if ($nodes !== false) {
            foreach ($nodes as $node) {
                if ($node instanceof \DOMElement) {
                    $names[] = $node->localName ?? '';
                }
            }
        }
        return $names;
    }

    private static function text(\DOMXPath $xpath, string $query): string
    {
        $nodes = $xpath->query($query);
        if ($nodes === false) {
            return '';
        }
        $node = $nodes->item(0);
        return $node instanceof \DOMElement ? trim($node->textContent) : '';
    }

    /** @return string[] */
    private static function textList(\DOMXPath $xpath, string $query): array
    {
        $list  = [];
        $nodes = $xpath->query($query);
        if ($nodes !== false) {
            foreach ($nodes as $node) {
                if ($node instanceof \DOMElement) {
                    $list[] = trim($node->textContent);
                }
            }
        }
        return $list;
    }

    private static function parseDate(string $text): ?\DateTimeImmutable
    {
        if ($text === '') {
            return null;
        }
        try {
            return new \DateTimeImmutable($text);
        } catch (\Exception) {
            return null;
        }
    }
}
