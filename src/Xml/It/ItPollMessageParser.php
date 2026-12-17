<?php

declare(strict_types=1);

namespace Eppresso\Xml\It;

use Eppresso\Enum\HostAddressType;
use Eppresso\Enum\It\ItDnsCheckStatus;
use Eppresso\Exception\EppParseException;
use Eppresso\Model\It\ItDomainStatus;
use Eppresso\Model\It\ItRemappedIdn;
use Eppresso\Model\It\Poll\ItBulkTransferRefundMessage;
use Eppresso\Model\It\Poll\ItContactUpdateMessage;
use Eppresso\Model\It\Poll\ItCreditMessage;
use Eppresso\Model\It\Poll\ItDebitOrRefundMessage;
use Eppresso\Model\It\Poll\ItDnsDetail;
use Eppresso\Model\It\Poll\ItDnsErrorMessage;
use Eppresso\Model\It\Poll\ItDnsNameserver;
use Eppresso\Model\It\Poll\ItDnsQuery;
use Eppresso\Model\It\Poll\ItDnsTest;
use Eppresso\Model\It\Poll\ItDnsTestNameserver;
use Eppresso\Model\It\Poll\ItDnsValidation;
use Eppresso\Model\It\Poll\ItDnsWarningMessage;
use Eppresso\Model\It\Poll\ItLostDelegationMessage;
use Eppresso\Model\It\Poll\ItPasswordReminderMessage;
use Eppresso\Model\It\Poll\ItPollMessage;
use Eppresso\Model\It\Poll\ItRemappedIdnMessage;
use Eppresso\Model\It\Poll\ItSecDnsValidation;
use Eppresso\Model\It\Poll\ItSimpleMessage;
use Eppresso\Model\It\Poll\ItStatusChangeMessage;
use Eppresso\Model\It\Poll\ItTransferMessage;
use Eppresso\Model\It\Poll\ItUnknownMessage;
use Eppresso\Model\It\Poll\ItWrongNamespace;
use Eppresso\Model\It\Poll\ItWrongNamespaceMessage;
use Eppresso\Model\HostAddress;
use Eppresso\Response\Contact\ContactInfoResponse;
use Eppresso\Response\It\ItContactInfoResponse;
use Eppresso\Response\It\ItDomainTransferResponse;
use Eppresso\Xml\Namespace\ItNamespaces;
use Eppresso\Xml\SecDnsXml;
use Eppresso\Xml\XmlParser;

/**
 * Reads the payload of a Registro.it poll message (Technical Guidelines v4.0, §4.3.2 and §6.7.4)
 * into an ItPollMessage.
 *
 * @internal
 */
final class ItPollMessageParser
{
    private \DOMXPath $xpath;

    private function __construct(private readonly XmlParser $parser)
    {
        $this->xpath = $parser->getXPath();
        $this->xpath->registerNamespace('extsecDNS', ItNamespaces::EXTSEC_DNS);
    }

    /**
     * Returns the typed message, an ItUnknownMessage for a payload the client does not know or
     * cannot parse, or null when the response has no payload.
     */
    public static function parse(XmlParser $parser): ?ItPollMessage
    {
        $self     = new self($parser);
        $elements = $self->payloadElements();
        if ($elements === []) {
            return null;
        }

        try {
            return $self->typed() ?? new ItUnknownMessage($self->serialize($elements));
        } catch (EppParseException $e) {
            return new ItUnknownMessage($self->serialize($elements), $e->getMessage());
        }
    }

    /**
     * @throws EppParseException
     */
    private function typed(): ?ItPollMessage
    {
        $ext = '//epp:response/epp:extension/';
        $res = '//epp:response/epp:resData/';

        $node = $this->first($ext . 'extepp:passwdReminder');
        if ($node !== null) {
            return new ItPasswordReminderMessage($this->parser->requiredDate('extepp:exDate', 'extepp:exDate', $node));
        }

        $node = $this->first($ext . 'extepp:wrongNamespaceReminder');
        if ($node !== null) {
            $namespaces = [];
            foreach ($this->all('extepp:wrongNamespaceInfo', $node) as $info) {
                $namespaces[] = new ItWrongNamespace(
                    wrongNamespace: $this->parser->optionalText('extepp:wrongNamespace', $info),
                    rightNamespace: $this->parser->requiredText(
                        'extepp:rightNamespace',
                        'extepp:rightNamespace',
                        $info,
                    ),
                );
            }

            return new ItWrongNamespaceMessage($namespaces);
        }

        $node = $this->first($ext . 'extepp:creditMsgData');
        if ($node !== null) {
            return new ItCreditMessage(
                credit:       $this->parser->requiredText('extepp:credit', 'extepp:credit', $node),
                untilDate:    $this->parser->optionalDate('extepp:untilDate', 'extepp:untilDate', $node),
                creditNeeded: $this->parser->optionalText('extepp:creditNeeded', $node),
            );
        }

        $node = $this->first($ext . 'extdom:remappedIdnData');
        if ($node !== null) {
            return new ItRemappedIdnMessage(new ItRemappedIdn(
                requested: $this->parser->requiredText('extdom:idnRequested', 'extdom:idnRequested', $node),
                created:   $this->parser->requiredText('extdom:idnCreated', 'extdom:idnCreated', $node),
            ));
        }

        $node = $this->first($ext . 'extdom:dnsErrorMsgData');
        if ($node !== null) {
            return new ItDnsErrorMessage($this->validation($node), $this->secDns());
        }

        $node = $this->first($ext . 'extdom:dnsWarningMsgData');
        if ($node !== null) {
            $change = $this->required('extdom:chgStatusMsgData', $node);
            [$name, $status] = $this->statusChange($change);

            return new ItDnsWarningMessage(
                name:         $name,
                targetStatus: $status,
                validation:   $this->validation($this->required('extdom:dnsWarningData', $node)),
                secDns:       $this->secDns(),
            );
        }

        $node = $this->first($ext . 'extdom:chgStatusMsgData');
        if ($node !== null) {
            [$name, $status] = $this->statusChange($node);

            return new ItStatusChangeMessage($name, $status);
        }

        $node = $this->first($ext . 'extdom:simpleMsgData');
        if ($node !== null) {
            return new ItSimpleMessage($this->texts('extdom:name', $node));
        }

        $node = $this->first($ext . 'extdom:dlgMsgData');
        if ($node !== null) {
            return new ItLostDelegationMessage(
                names:      $this->texts('extdom:name', $node),
                nameserver: $this->parser->requiredText('extdom:ns', 'extdom:ns', $node),
            );
        }

        $node = $this->first($ext . 'extdom:delayedDebitAndRefundMsgData');
        if ($node !== null) {
            return new ItDebitOrRefundMessage(
                name:      $this->parser->requiredText('extdom:name', 'extdom:name', $node),
                amount:    $this->parser->requiredText('extdom:amount', 'extdom:amount', $node),
                debitDate: $this->parser->optionalDate('extdom:debitDate', 'extdom:debitDate', $node),
            );
        }

        $node = $this->first($ext . 'extdom:refundRenewsForBulkTransferMsgData');
        if ($node !== null) {
            $domainsNum = $this->parser->requiredText('extdom:domainsNum', 'extdom:domainsNum', $node);
            if (!ctype_digit($domainsNum)) {
                throw $this->parser->fieldException(
                    sprintf('Invalid number "%s" for extdom:domainsNum', $domainsNum),
                    'extdom:domainsNum',
                    $domainsNum,
                );
            }

            return new ItBulkTransferRefundMessage(
                domainsNum:     (int) $domainsNum,
                amount:         $this->parser->requiredText('extdom:amount', 'extdom:amount', $node),
                bulkTransferId: $this->parser->requiredText('extdom:bulkTransferId', 'extdom:bulkTransferId', $node),
            );
        }

        $transfer = ItDomainTransferResponse::transferFrom($this->parser);
        if ($transfer !== null) {
            return new ItTransferMessage($transfer);
        }

        $node = $this->first($res . 'contact:infData');
        if ($node !== null) {
            return new ItContactUpdateMessage(ItContactInfoResponse::itContactFrom(
                $this->parser,
                ContactInfoResponse::contactFrom($this->parser, $node),
                $this->first($ext . 'extcon:infData'),
            ));
        }

        return null;
    }

    /**
     * Reads an extdom:targetStatus element (status change messages and update responses).
     */
    public static function targetStatus(XmlParser $parser, \DOMElement $target): ItDomainStatus
    {
        $self = new self($parser);

        return ItDomainStatus::fromValues(
            $self->attributes('domain:status', 's', $target),
            $self->attributes('rgp:rgpStatus', 's', $target),
            $self->attributes('extdom:ownStatus', 's', $target),
        );
    }

    /**
     * @return array{string, ItDomainStatus}
     * @throws EppParseException
     */
    private function statusChange(\DOMElement $node): array
    {
        return [
            $this->parser->requiredText('extdom:name', 'extdom:name', $node),
            self::targetStatus($this->parser, $this->required('extdom:targetStatus', $node)),
        ];
    }

    /**
     * @throws EppParseException
     */
    private function validation(\DOMElement $node): ItDnsValidation
    {
        $nameservers = [];
        foreach ($this->all('extdom:nameservers/extdom:nameserver', $node) as $ns) {
            $addresses = [];
            foreach ($this->all('extdom:address', $ns) as $address) {
                $addresses[] = new HostAddress(
                    address: trim($address->textContent),
                    type:    strtolower($address->getAttribute('type')) === 'ipv6'
                        ? HostAddressType::V6
                        : HostAddressType::V4,
                );
            }
            $nameservers[] = new ItDnsNameserver($ns->getAttribute('name'), $addresses);
        }

        $version = $node->getAttribute('version');

        return new ItDnsValidation(
            domain:         $this->parser->requiredText('extdom:domain', 'extdom:domain', $node),
            status:         $this->status(
                $this->parser->requiredText('extdom:status', 'extdom:status', $node),
                'extdom:status',
            ),
            validationId:   $this->parser->requiredText('extdom:validationId', 'extdom:validationId', $node),
            validationDate: $this->parser->requiredDate('extdom:validationDate', 'extdom:validationDate', $node),
            nameservers:    $nameservers,
            tests:          $this->tests('extdom', $node),
            queries:        $this->queries('extdom', $node),
            version:        $version !== '' ? $version : null,
        );
    }

    /**
     * extsecDNS:secDnsErrorMsgData follows the DNS check data when the domain has DS records
     * (Guidelines §5.10).
     *
     * @throws EppParseException
     */
    private function secDns(): ?ItSecDnsValidation
    {
        $node = $this->first('//epp:response/epp:extension/extsecDNS:secDnsErrorMsgData');
        if ($node === null) {
            return null;
        }

        $dsOrKeys = $this->first('extsecDNS:dsOrKeys', $node);
        $dsData   = $dsOrKeys !== null ? SecDnsXml::dsData($this->parser, $dsOrKeys) : [];

        return new ItSecDnsValidation(
            dsData:  $dsData,
            tests:   $this->tests('extsecDNS', $node),
            queries: $this->queries('extsecDNS', $node),
        );
    }

    /**
     * @return list<ItDnsTest>
     * @throws EppParseException
     */
    private function tests(string $prefix, \DOMElement $node): array
    {
        $tests = [];
        foreach ($this->all($prefix . ':tests/' . $prefix . ':test', $node) as $test) {
            $nameservers = [];
            foreach ($this->all($prefix . ':nameserver', $test) as $ns) {
                $nameservers[] = new ItDnsTestNameserver(
                    name:    $ns->getAttribute('name'),
                    status:  $this->status($ns->getAttribute('status'), $prefix . ':nameserver@status'),
                    details: $this->details($prefix, $ns),
                );
            }

            $status = $test->getAttribute('status');
            $tests[] = new ItDnsTest(
                name:        $test->getAttribute('name'),
                status:      $status !== '' ? $this->status($status, $prefix . ':test@status') : null,
                skipped:     in_array($test->getAttribute('skipped'), ['true', '1'], true),
                nameservers: $nameservers,
                details:     $this->details($prefix, $test),
            );
        }

        return $tests;
    }

    /**
     * @return list<ItDnsDetail>
     * @throws EppParseException
     */
    private function details(string $prefix, \DOMElement $node): array
    {
        $details = [];
        foreach ($this->all($prefix . ':detail', $node) as $detail) {
            $name    = $detail->getAttribute('name');
            $status  = $detail->getAttribute('status');
            $queryId = $detail->getAttribute('queryId');

            $details[] = new ItDnsDetail(
                text:    self::compact(trim($detail->textContent)),
                name:    $name !== '' ? $name : null,
                status:  $status !== '' ? $this->status($status, $prefix . ':detail@status') : null,
                queryId: ctype_digit($queryId) ? (int) $queryId : null,
            );
        }

        return $details;
    }

    /**
     * @return list<ItDnsQuery>
     * @throws EppParseException
     */
    private function queries(string $prefix, \DOMElement $node): array
    {
        $queries = [];
        foreach ($this->all($prefix . ':queries/' . $prefix . ':query', $node) as $query) {
            $id        = $query->getAttribute('id');
            $queries[] = new ItDnsQuery(
                id:          ctype_digit($id) ? (int) $id : null,
                queryFor:    $this->parser->requiredText($prefix . ':queryFor', $prefix . ':queryFor', $query),
                type:        $this->parser->requiredText($prefix . ':type', $prefix . ':type', $query),
                destination: self::compact((string) $this->parser->optionalText($prefix . ':destination', $query)),
                result:      self::compact((string) $this->parser->optionalText($prefix . ':result', $query)),
            );
        }

        return $queries;
    }

    /**
     * @throws EppParseException
     */
    private function status(string $value, string $field): ItDnsCheckStatus
    {
        return $this->parser->parseEnum(ItDnsCheckStatus::class, $value, $field);
    }

    /**
     * @return list<\DOMElement> The element children of <resData> and <extension>.
     */
    private function payloadElements(): array
    {
        return [
            ...$this->all('//epp:response/epp:resData/*'),
            ...$this->all('//epp:response/epp:extension/*'),
        ];
    }

    /**
     * @param list<\DOMElement> $elements
     */
    private function serialize(array $elements): string
    {
        return implode("\n", array_map(
            static fn (\DOMElement $e): string => (string) $e->ownerDocument?->saveXML($e),
            $elements,
        ));
    }

    private function first(string $query, ?\DOMElement $context = null): ?\DOMElement
    {
        return $this->all($query, $context)[0] ?? null;
    }

    /**
     * @throws EppParseException
     */
    private function required(string $query, \DOMElement $context): \DOMElement
    {
        return $this->first($query, $context)
            ?? throw $this->parser->fieldException(sprintf('Missing required field %s', $query), $query);
    }

    /**
     * @return list<\DOMElement>
     */
    private function all(string $query, ?\DOMElement $context = null): array
    {
        $elements = [];
        foreach ($this->xpath->query($query, $context) ?: [] as $node) {
            if ($node instanceof \DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }

    /**
     * @return list<string>
     */
    private function texts(string $query, \DOMElement $context): array
    {
        return array_values(array_filter(
            array_map(static fn (\DOMElement $e): string => trim($e->textContent), $this->all($query, $context)),
            static fn (string $text): bool => $text !== '',
        ));
    }

    /**
     * @return list<string>
     */
    private function attributes(string $query, string $attribute, \DOMElement $context): array
    {
        return array_values(array_filter(
            array_map(static fn (\DOMElement $e): string => $e->getAttribute($attribute), $this->all($query, $context)),
            static fn (string $value): bool => $value !== '',
        ));
    }

    /**
     * Collapses the line breaks and indentation that the registry leaves inside long values.
     */
    private static function compact(string $text): string
    {
        return (string) preg_replace('/\s*\n\s*/', ' ', $text);
    }
}
