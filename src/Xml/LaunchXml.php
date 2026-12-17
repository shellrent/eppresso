<?php

declare(strict_types=1);

namespace Eppresso\Xml;

use Eppresso\Enum\Launch\LaunchPhaseName;
use Eppresso\Enum\Launch\LaunchStatus;
use Eppresso\Exception\EppParseException;
use Eppresso\Model\Launch\LaunchApplication;
use Eppresso\Model\Launch\LaunchCheck;
use Eppresso\Model\Launch\LaunchCheckData;
use Eppresso\Model\Launch\LaunchCheckResult;
use Eppresso\Model\Launch\LaunchClaimKey;
use Eppresso\Model\Launch\LaunchCreate;
use Eppresso\Model\Launch\LaunchInfo;
use Eppresso\Model\Launch\LaunchInfoData;
use Eppresso\Model\Launch\LaunchPhase;
use Eppresso\Xml\Namespace\RfcNamespaces;

/**
 * Builds and reads the launch-1.0 extension (RFC 8334) for every registry. Registry rules (e.g.
 * the .it.com sunrise without host attributes) are checked by the registry validators.
 */
final class LaunchXml
{
    private const string NS = RfcNamespaces::LAUNCH;

    /** UTC, as in the .it.com examples (§25). */
    private const string DATE_FORMAT = 'Y-m-d\TH:i:s\Z';

    public static function appendCheck(\DOMDocument $dom, \DOMElement $extension, LaunchCheck $check): void
    {
        $element = $extension->appendChild($dom->createElementNS(self::NS, 'launch:check'));
        $element->setAttribute('type', $check->type->value);
        if ($check->phase !== null) {
            $element->appendChild(self::phase($dom, $check->phase));
        }
    }

    public static function appendCreate(\DOMDocument $dom, \DOMElement $extension, LaunchCreate $create): void
    {
        $element = $extension->appendChild($dom->createElementNS(self::NS, 'launch:create'));
        if ($create->type !== null) {
            $element->setAttribute('type', $create->type->value);
        }
        $element->appendChild(self::phase($dom, $create->phase));

        foreach ($create->encodedSignedMarks as $mark) {
            $element->appendChild(XmlBuilder::textElementNS(
                $dom,
                RfcNamespaces::SIGNED_MARK,
                'signedMark:encodedSignedMark',
                trim($mark),
            ));
        }

        foreach ($create->notices as $notice) {
            $noticeElement = $element->appendChild($dom->createElementNS(self::NS, 'launch:notice'));
            $noticeId      = XmlBuilder::textElementNS($dom, self::NS, 'launch:noticeID', $notice->noticeId);
            if ($notice->validatorId !== null) {
                $noticeId->setAttribute('validatorID', $notice->validatorId);
            }
            $noticeElement->appendChild($noticeId);
            $noticeElement->appendChild(XmlBuilder::textElementNS(
                $dom,
                self::NS,
                'launch:notAfter',
                self::utc($notice->notAfter),
            ));
            $noticeElement->appendChild(XmlBuilder::textElementNS(
                $dom,
                self::NS,
                'launch:acceptedDate',
                self::utc($notice->acceptedDate),
            ));
        }
    }

    public static function appendInfo(\DOMDocument $dom, \DOMElement $extension, LaunchInfo $info): void
    {
        $element = $extension->appendChild($dom->createElementNS(self::NS, 'launch:info'));
        $element->setAttribute('includeMark', $info->includeMark ? 'true' : 'false');
        $element->appendChild(self::phase($dom, $info->phase));
        if ($info->applicationId !== null) {
            $element->appendChild(
                XmlBuilder::textElementNS($dom, self::NS, 'launch:applicationID', $info->applicationId),
            );
        }
    }

    /**
     * Appends <launch:update> or <launch:delete> to <extension>.
     *
     * @param 'update'|'delete' $command
     */
    public static function appendApplication(
        \DOMDocument $dom,
        \DOMElement $extension,
        string $command,
        LaunchApplication $application,
    ): void {
        $element = $extension->appendChild($dom->createElementNS(self::NS, 'launch:' . $command));
        $element->appendChild(self::phase($dom, $application->phase));
        $element->appendChild(
            XmlBuilder::textElementNS($dom, self::NS, 'launch:applicationID', $application->applicationId),
        );
    }

    /**
     * The <launch:chkData> of a claims or trademark check, or null when there is none.
     *
     * @throws EppParseException
     */
    public static function parseCheck(XmlParser $parser): ?LaunchCheckData
    {
        $data = self::element($parser, '//epp:response/epp:extension/launch:chkData');
        if ($data === null) {
            return null;
        }

        $results = [];
        foreach (self::elements($parser, 'launch:cd', $data) as $cd) {
            $name = self::element($parser, 'launch:name', $cd);
            if ($name === null) {
                throw $parser->fieldException('Missing required field launch:name', 'launch:name');
            }

            $claimKeys = [];
            foreach (self::elements($parser, 'launch:claimKey', $cd) as $claimKey) {
                $claimKeys[] = new LaunchClaimKey(
                    key:         self::token($claimKey->textContent),
                    validatorId: self::attribute($claimKey, 'validatorID'),
                );
            }

            $results[] = new LaunchCheckResult(
                name:      trim($name->textContent),
                exists:    self::boolean($parser, $name, 'exists', 'launch:name/@exists'),
                claimKeys: $claimKeys,
            );
        }

        $phase = self::element($parser, 'launch:phase', $data);

        return new LaunchCheckData($phase !== null ? self::parsePhase($parser, $phase) : null, $results);
    }

    /**
     * The <launch:creData> of a create response, or null when there is none.
     *
     * @throws EppParseException
     */
    public static function parseCreate(XmlParser $parser): ?LaunchApplication
    {
        $data = self::element($parser, '//epp:response/epp:extension/launch:creData');
        if ($data === null) {
            return null;
        }

        return new LaunchApplication(
            self::requiredPhase($parser, $data),
            self::token($parser->requiredText('launch:applicationID', 'launch:applicationID', $data)),
        );
    }

    /**
     * The <launch:infData> of an info response, or null when there is none.
     *
     * @throws EppParseException
     */
    public static function parseInfo(XmlParser $parser): ?LaunchInfoData
    {
        $data = self::element($parser, '//epp:response/epp:extension/launch:infData');
        if ($data === null) {
            return null;
        }

        $status = self::element($parser, 'launch:status', $data);
        $marks  = [];
        foreach ($parser->getXPath()->query('*[local-name()="mark"]', $data) ?: [] as $mark) {
            if ($mark instanceof \DOMElement && $mark->namespaceURI === RfcNamespaces::MARK) {
                $marks[] = (string) $parser->getDocument()->saveXML($mark);
            }
        }

        $applicationId = $parser->optionalText('launch:applicationID', $data);

        return new LaunchInfoData(
            phase:         self::requiredPhase($parser, $data),
            applicationId: $applicationId !== null ? self::token($applicationId) : null,
            status:        $status !== null
                ? $parser->parseEnum(LaunchStatus::class, $status->getAttribute('s'), 'launch:status/@s')
                : null,
            statusName:    $status !== null ? self::attribute($status, 'name') : null,
            statusMessage: $status !== null && trim($status->textContent) !== ''
                ? self::token($status->textContent)
                : null,
            marks:         $marks,
        );
    }

    private static function phase(\DOMDocument $dom, LaunchPhase $phase): \DOMElement
    {
        $element = XmlBuilder::textElementNS($dom, self::NS, 'launch:phase', $phase->phase->value);
        if ($phase->name !== null) {
            $element->setAttribute('name', $phase->name);
        }

        return $element;
    }

    /**
     * @throws EppParseException
     */
    private static function requiredPhase(XmlParser $parser, \DOMElement $context): LaunchPhase
    {
        $phase = self::element($parser, 'launch:phase', $context);
        if ($phase === null) {
            throw $parser->fieldException('Missing required field launch:phase', 'launch:phase');
        }

        return self::parsePhase($parser, $phase);
    }

    /**
     * @throws EppParseException
     */
    private static function parsePhase(XmlParser $parser, \DOMElement $phase): LaunchPhase
    {
        try {
            return new LaunchPhase(
                $parser->parseEnum(LaunchPhaseName::class, trim($phase->textContent), 'launch:phase'),
                self::attribute($phase, 'name'),
            );
        } catch (\InvalidArgumentException $e) {
            throw $parser->fieldException($e->getMessage(), 'launch:phase', null, $e);
        }
    }

    private static function utc(\DateTimeImmutable $date): string
    {
        return $date->setTimezone(new \DateTimeZone('UTC'))->format(self::DATE_FORMAT);
    }

    /**
     * @throws EppParseException
     */
    private static function boolean(XmlParser $parser, \DOMElement $element, string $name, string $field): bool
    {
        return match (trim($element->getAttribute($name))) {
            '1', 'true'  => true,
            '0', 'false' => false,
            default      => throw $parser->fieldException(
                sprintf('Invalid boolean "%s" for %s', $element->getAttribute($name), $field),
                $field,
                $element->getAttribute($name),
            ),
        };
    }

    /**
     * Collapses whitespace, as for xs:token: values may be wrapped over several lines.
     */
    private static function token(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private static function attribute(\DOMElement $element, string $name): ?string
    {
        $value = $element->hasAttribute($name) ? trim($element->getAttribute($name)) : '';
        return $value !== '' ? $value : null;
    }

    private static function element(XmlParser $parser, string $query, ?\DOMElement $context = null): ?\DOMElement
    {
        return self::elements($parser, $query, $context)[0] ?? null;
    }

    /**
     * @return list<\DOMElement>
     */
    private static function elements(XmlParser $parser, string $query, ?\DOMElement $context = null): array
    {
        $nodes = $parser->getXPath()->query($query, $context);
        if ($nodes === false) {
            return [];
        }

        $elements = [];
        foreach ($nodes as $node) {
            if ($node instanceof \DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }
}
