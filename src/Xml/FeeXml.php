<?php

declare(strict_types=1);

namespace Eppresso\Xml;

use Eppresso\Enum\FeeApplied;
use Eppresso\Enum\FeeCommandName;
use Eppresso\Enum\PeriodUnit;
use Eppresso\Exception\EppParseException;
use Eppresso\Model\Fee\FeeAmount;
use Eppresso\Model\Fee\FeeCharge;
use Eppresso\Model\Fee\FeeCheckCommand;
use Eppresso\Model\Fee\FeeCheckData;
use Eppresso\Model\Fee\FeeCheckResult;
use Eppresso\Model\Fee\FeeCommandResult;
use Eppresso\Model\Fee\FeeItem;
use Eppresso\Model\Fee\FeeTransactionData;
use Eppresso\Model\Period;
use Eppresso\Xml\Namespace\RfcNamespaces;

/**
 * Builds and reads the fee-1.0 extension (RFC 8748) for every registry. Registry rules (e.g.
 * the .it.com currency) are checked by the registry validators, not here.
 */
final class FeeXml
{
    private const string NS = RfcNamespaces::FEE;

    /**
     * Appends <fee:check> to <extension>: the optional currency, then one <fee:command> per
     * command, each with at most one <fee:period>.
     *
     * @param list<FeeCheckCommand> $commands
     */
    public static function appendCheck(
        \DOMDocument $dom,
        \DOMElement $extension,
        array $commands,
        ?string $currency = null,
    ): void {
        if ($commands === []) {
            return;
        }

        $check = $extension->appendChild($dom->createElementNS(self::NS, 'fee:check'));
        if ($currency !== null) {
            $check->appendChild(XmlBuilder::textElementNS($dom, self::NS, 'fee:currency', $currency));
        }

        foreach ($commands as $command) {
            $element = $dom->createElementNS(self::NS, 'fee:command');
            $element->setAttribute('name', $command->name->value);
            $attributes = [
                'customName' => $command->customName,
                'phase'      => $command->phase,
                'subphase'   => $command->subphase,
            ];
            foreach ($attributes as $name => $value) {
                if ($value !== null) {
                    $element->setAttribute($name, $value);
                }
            }

            if ($command->period !== null) {
                $period = XmlBuilder::textElementNS($dom, self::NS, 'fee:period', $command->period->toXmlValue());
                $period->setAttribute('unit', $command->period->unit->value);
                $element->appendChild($period);
            }

            $check->appendChild($element);
        }
    }

    /**
     * Appends <fee:create>, <fee:renew>, <fee:transfer> or <fee:update> to <extension>.
     *
     * @param 'create'|'renew'|'transfer'|'update' $command
     */
    public static function appendTransform(
        \DOMDocument $dom,
        \DOMElement $extension,
        string $command,
        ?FeeCharge $charge,
    ): void {
        if ($charge === null) {
            return;
        }

        $element = $extension->appendChild($dom->createElementNS(self::NS, 'fee:' . $command));
        if ($charge->currency !== null) {
            $element->appendChild(XmlBuilder::textElementNS($dom, self::NS, 'fee:currency', $charge->currency));
        }
        $element->appendChild(XmlBuilder::textElementNS($dom, self::NS, 'fee:fee', $charge->amount));
    }

    /**
     * The <fee:chkData> of a check response, or null when there is none.
     *
     * @throws EppParseException If a mandatory element is missing or a value is invalid.
     */
    public static function parseCheck(XmlParser $parser): ?FeeCheckData
    {
        $chkData = self::element($parser, '//epp:response/epp:extension/fee:chkData');
        if ($chkData === null) {
            return null;
        }

        $results = [];
        foreach (self::elements($parser, 'fee:cd', $chkData) as $cd) {
            $commands = [];
            foreach (self::elements($parser, 'fee:command', $cd) as $command) {
                $commands[] = new FeeCommandResult(
                    name:       $parser->parseEnum(
                        FeeCommandName::class,
                        $command->getAttribute('name'),
                        'fee:command/@name',
                    ),
                    period:     self::period($parser, $command),
                    fees:       self::items($parser, 'fee:fee', $command),
                    credits:    self::items($parser, 'fee:credit', $command),
                    standard:   self::boolean($parser, $command, 'standard') ?? false,
                    reason:     self::token($parser->optionalText('fee:reason', $command)),
                    customName: self::attribute($command, 'customName'),
                    phase:      self::attribute($command, 'phase'),
                    subphase:   self::attribute($command, 'subphase'),
                );
            }

            $results[] = new FeeCheckResult(
                objectId:  $parser->requiredText('fee:objID', 'fee:objID', $cd),
                available: self::boolean($parser, $cd, 'avail') ?? true,
                class:     $parser->optionalText('fee:class', $cd),
                reason:    self::token($parser->optionalText('fee:reason', $cd)),
                commands:  $commands,
            );
        }

        return new FeeCheckData(
            currency: $parser->requiredText('fee:currency', 'fee:currency', $chkData),
            results:  $results,
        );
    }

    /**
     * The fee data of a transform response or transfer query: $localName is creData, renData,
     * trnData, updData or delData. Null when the response has none.
     *
     * @throws EppParseException If a value is invalid.
     */
    public static function parseTransaction(XmlParser $parser, string $localName): ?FeeTransactionData
    {
        $data = self::element($parser, '//epp:response/epp:extension/fee:' . $localName);
        if ($data === null) {
            return null;
        }

        return new FeeTransactionData(
            currency:    $parser->optionalText('fee:currency', $data),
            period:      self::period($parser, $data),
            fees:        self::items($parser, 'fee:fee', $data),
            credits:     self::items($parser, 'fee:credit', $data),
            balance:     self::decimal($parser, 'fee:balance', $data),
            creditLimit: self::decimal($parser, 'fee:creditLimit', $data),
        );
    }

    /**
     * @return list<FeeItem>
     * @throws EppParseException
     */
    private static function items(XmlParser $parser, string $query, \DOMElement $context): array
    {
        $items = [];
        foreach (self::elements($parser, $query, $context) as $element) {
            $applied = self::attribute($element, 'applied');
            $items[] = new FeeItem(
                amount:      self::amount($parser, trim($element->textContent), $query),
                description: self::attribute($element, 'description'),
                lang:        self::attribute($element, 'lang') ?? 'en',
                refundable:  self::boolean($parser, $element, 'refundable'),
                gracePeriod: self::attribute($element, 'grace-period'),
                applied:     $applied !== null
                    ? $parser->parseEnum(FeeApplied::class, $applied, $query . '/@applied')
                    : null,
            );
        }

        return $items;
    }

    /**
     * @throws EppParseException
     */
    private static function period(XmlParser $parser, \DOMElement $context): ?Period
    {
        $element = self::element($parser, 'fee:period', $context);
        if ($element === null) {
            return null;
        }

        $value = trim($element->textContent);
        if (preg_match('/^\d{1,3}$/', $value) !== 1) {
            throw $parser->fieldException(sprintf('Invalid period "%s" for fee:period', $value), 'fee:period', $value);
        }

        return new Period(
            (int) $value,
            $parser->parseEnum(PeriodUnit::class, $element->getAttribute('unit') ?: 'y', 'fee:period/@unit'),
        );
    }

    /**
     * @throws EppParseException
     */
    private static function decimal(XmlParser $parser, string $query, \DOMElement $context): ?string
    {
        $text = $parser->optionalText($query, $context);
        return $text !== null ? self::amount($parser, $text, $query) : null;
    }

    /**
     * @throws EppParseException
     */
    private static function amount(XmlParser $parser, string $value, string $field): string
    {
        if (!FeeAmount::isDecimal($value)) {
            throw $parser->fieldException(sprintf('Invalid amount "%s" for %s', $value, $field), $field, $value);
        }

        return $value;
    }

    /**
     * An xs:boolean attribute, or null when it is missing.
     *
     * @throws EppParseException
     */
    private static function boolean(XmlParser $parser, \DOMElement $element, string $name): ?bool
    {
        $value = self::attribute($element, $name);

        return match ($value) {
            null           => null,
            '1', 'true'    => true,
            '0', 'false'   => false,
            default        => throw $parser->fieldException(
                sprintf('Invalid boolean "%s" for @%s', $value, $name),
                '@' . $name,
                $value,
            ),
        };
    }

    /**
     * Collapses whitespace, as for xs:token: reasons may be wrapped over several lines.
     */
    private static function token(?string $text): ?string
    {
        return $text !== null ? (string) preg_replace('/\s+/u', ' ', $text) : null;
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
