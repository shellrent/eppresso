<?php

declare(strict_types=1);

namespace Eppresso\Xml;

use Eppresso\Enum\RgpStatus;
use Eppresso\Exception\EppParseException;
use Eppresso\Model\Rgp\RestoreReport;
use Eppresso\Xml\Namespace\RfcNamespaces;

/**
 * Builds and reads the Registry Grace Period extension of RFC 3915 (rgp-1.0) for every registry.
 */
final class RgpXml
{
    /**
     * Appends <rgp:update><rgp:restore op="request"/></rgp:update> to <extension>.
     */
    public static function appendRestoreRequest(\DOMDocument $dom, \DOMElement $extension): void
    {
        $rgpUpdate = $dom->createElementNS(RfcNamespaces::RGP, 'rgp:update');
        $extension->appendChild($rgpUpdate);

        $restore = $dom->createElementNS(RfcNamespaces::RGP, 'rgp:restore');
        $restore->setAttribute('op', 'request');
        $rgpUpdate->appendChild($restore);
    }

    /**
     * Appends <rgp:update><rgp:restore op="report"><rgp:report>... to <extension> (RFC 3915
     * §4.2.5). Dates are sent in UTC.
     */
    public static function appendRestoreReport(\DOMDocument $dom, \DOMElement $extension, RestoreReport $report): void
    {
        $ns      = RfcNamespaces::RGP;
        $restore = $extension->appendChild($dom->createElementNS($ns, 'rgp:update'))
            ->appendChild($dom->createElementNS($ns, 'rgp:restore'));
        $restore->setAttribute('op', 'report');
        $element = $restore->appendChild($dom->createElementNS($ns, 'rgp:report'));

        $utc   = static fn (\DateTimeImmutable $date): string => $date
            ->setTimezone(new \DateTimeZone('UTC'))
            ->format('Y-m-d\\TH:i:s\\Z');
        $texts = [
            ['rgp:preData', $report->preData, false],
            ['rgp:postData', $report->postData, false],
            ['rgp:delTime', $utc($report->delTime), false],
            ['rgp:resTime', $utc($report->resTime), false],
            ['rgp:resReason', $report->resReason, true],
        ];
        foreach ($report->statements as $statement) {
            $texts[] = ['rgp:statement', $statement, true];
        }
        if ($report->other !== null) {
            $texts[] = ['rgp:other', $report->other, false];
        }

        foreach ($texts as [$name, $value, $hasLang]) {
            $child = XmlBuilder::textElementNS($dom, $ns, $name, $value);
            if ($hasLang && $report->lang !== null) {
                $child->setAttribute('lang', $report->lang);
            }
            $element->appendChild($child);
        }
    }

    /**
     * The statuses of <rgp:infData> (domain info) or <rgp:upData> (restore response), also when
     * the server moved the element into <extValue> because rgp-1.0 was not declared at login
     * (RFC 9038).
     *
     * @param 'infData'|'upData' $element
     * @return list<RgpStatus>
     * @throws EppParseException If a status is not one of RFC 3915.
     */
    public static function parseStatuses(XmlParser $parser, string $element): array
    {
        $nodes = $parser->getXPath()->query(
            '//epp:response/epp:extension/rgp:' . $element . '/rgp:rgpStatus'
            . ' | //epp:response/epp:result[@code < 2000]/epp:extValue/epp:value/rgp:' . $element . '/rgp:rgpStatus',
        );

        $statuses = [];
        foreach ($nodes !== false ? $nodes : [] as $node) {
            if ($node instanceof \DOMElement) {
                $statuses[] = $parser->parseEnum(RgpStatus::class, $node->getAttribute('s'), 'rgp:rgpStatus/@s');
            }
        }

        return $statuses;
    }
}
