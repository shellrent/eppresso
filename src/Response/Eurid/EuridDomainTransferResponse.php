<?php

declare(strict_types=1);

namespace Eppresso\Response\Eurid;

use Eppresso\Enum\Eurid\EuridContactType;
use Eppresso\Enum\TransferStatus;
use Eppresso\Model\Eurid\EuridTransfer;
use Eppresso\Model\Eurid\EuridTransferDetails;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\Domain\DomainInfoResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\SecDnsXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from an EURid domain:transfer (Registration Guidelines Part 2, June 2026, §6.7.5).
 *
 * A request answers 1000 (transferred at once, serverApproved) or 1001 (in the validation
 * queue, pending); a query answers with the transfer status and the domain-ext:trnData
 * details. $transfer is null when the response has no domain:trnData.
 */
readonly class EuridDomainTransferResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public ?EuridTransfer $transfer = null,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws \Eppresso\Exception\EppParseException If domain:trnData or domain-ext:trnData is incomplete.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        return new self(ResponseMeta::fromXmlParser($parser), self::transferFrom($parser));
    }

    /**
     * Reads domain:trnData and domain-ext:trnData, in a transfer response or a poll message.
     *
     * @internal
     * @throws \Eppresso\Exception\EppParseException If domain:trnData or domain-ext:trnData is incomplete.
     */
    public static function transferFrom(XmlParser $parser): ?EuridTransfer
    {
        $xpath = $parser->getXPath();
        $nodes = $xpath->query('//epp:response/epp:resData/domain:trnData');
        $node  = $nodes !== false ? $nodes->item(0) : null;
        if (!$node instanceof \DOMElement) {
            return null;
        }

        return new EuridTransfer(
            name:     $parser->requiredText('domain:name', 'domain:name', $node),
            trStatus: $parser->parseEnum(
                TransferStatus::class,
                $parser->requiredText('domain:trStatus', 'domain:trStatus', $node),
                'domain:trStatus',
            ),
            reID:     $parser->requiredText('domain:reID', 'domain:reID', $node),
            reDate:   $parser->requiredDate('domain:reDate', 'domain:reDate', $node),
            acID:     $parser->requiredText('domain:acID', 'domain:acID', $node),
            acDate:   $parser->requiredDate('domain:acDate', 'domain:acDate', $node),
            exDate:   $parser->optionalDate('domain:exDate', 'domain:exDate', $node),
            details:  self::detailsFrom($parser),
        );
    }

    /**
     * @throws \Eppresso\Exception\EppParseException If a mandatory element of domain-ext:trnData is missing.
     */
    private static function detailsFrom(XmlParser $parser): ?EuridTransferDetails
    {
        $xpath = $parser->getXPath();
        $xpath->registerNamespace('dext', EuridNamespaces::DOMAIN_EXT);

        $nodes = $xpath->query('//epp:response/epp:extension/dext:trnData');
        $node  = $nodes !== false ? $nodes->item(0) : null;
        if (!$node instanceof \DOMElement) {
            return null;
        }

        $contacts = static fn (EuridContactType $type): array => self::texts(
            $xpath,
            'dext:contact[@type="' . $type->value . '"]',
            $node,
        );

        $nsNodes     = $xpath->query('dext:ns', $node);
        $nsNode      = $nsNodes !== false ? $nsNodes->item(0) : null;
        $nameservers = $nsNode instanceof \DOMElement ? DomainInfoResponse::nameserversFrom($parser, $nsNode) : [];

        $secDnsNodes = $xpath->query('//epp:response/epp:extension/secDNS:infData');
        $secDns      = $secDnsNodes !== false ? $secDnsNodes->item(0) : null;

        $flag = static fn (string $name): bool => in_array(
            strtolower($parser->optionalText('dext:' . $name, $node) ?? ''),
            ['true', '1'],
            true,
        );

        return new EuridTransferDetails(
            onHold:                         $flag('onHold'),
            reserved:                       $flag('reserved'),
            quarantined:                    $flag('quarantined'),
            suspended:                      $flag('suspended'),
            delayed:                        $flag('delayed'),
            registrant:                     $parser->requiredText('dext:registrant', 'domain-ext:registrant', $node),
            reason:                         $parser->optionalText('dext:reason', $node) ?? '',
            registrantCountry:              $parser->optionalText('dext:registrantCountry', $node) ?? '',
            billingContact:                 $contacts(EuridContactType::Billing)[0] ?? null,
            techContacts:                   $contacts(EuridContactType::Tech),
            onsiteContacts:                 $contacts(EuridContactType::Onsite),
            resellerContact:                $contacts(EuridContactType::Reseller)[0] ?? null,
            nameservers:                    $nameservers,
            nsgroups:                       self::texts($xpath, 'dext:nsgroup', $node),
            keygroup:                       $parser->optionalText('dext:keygroup', $node),
            scheduledSuspensionDate:        $parser->optionalDate(
                'dext:scheduledSuspensionDate',
                'domain-ext:scheduledSuspensionDate',
                $node,
            ),
            deletionDate:                   $parser->optionalDate(
                'dext:deletionDate',
                'domain-ext:deletionDate',
                $node,
            ),
            registrantCountryOfCitizenship: $parser->optionalText('dext:registrantCountryOfCitizenship', $node),
            registrarReference:             $parser->optionalText('dext:registrarReference', $node),
            keyData:                        $secDns instanceof \DOMElement ? SecDnsXml::keyData($parser, $secDns) : [],
        );
    }

    /**
     * @return list<string>
     */
    private static function texts(\DOMXPath $xpath, string $query, \DOMElement $context): array
    {
        $values = [];
        $nodes  = $xpath->query($query, $context);
        foreach ($nodes !== false ? $nodes : [] as $node) {
            $value = $node instanceof \DOMElement ? trim($node->textContent) : '';
            if ($value !== '') {
                $values[] = $value;
            }
        }

        return $values;
    }
}
