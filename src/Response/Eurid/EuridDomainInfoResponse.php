<?php

declare(strict_types=1);

namespace Eppresso\Response\Eurid;

use Eppresso\Enum\Eurid\EuridContactType;
use Eppresso\Exception\EppParseException;
use Eppresso\Model\Eurid\EuridDomain;
use Eppresso\Model\Eurid\EuridDomainExtData;
use Eppresso\Model\Eurid\EuridTransferCode;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\Domain\DomainInfoResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Eurid\EuridXml;
use Eppresso\Xml\SecDnsXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from a domain:info command for EURid (.eu) domains (Registration Guidelines Part 2,
 * June 2026, §6.4.3): the RFC data, domain-ext:infData, the transfer code with its validity
 * (authInfo-1.1), the DNSSEC keys (secDNS:infData) and the IDN forms (idn:mapping).
 */
readonly class EuridDomainInfoResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public EuridDomain $domain,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws EppParseException If the XML is malformed or a field is invalid.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $rfc = DomainInfoResponse::fromXmlParser($parser)->domain;
        EuridXml::registerNamespaces($parser);

        $infData = EuridXml::element($parser, '//epp:response/epp:extension/dext:infData');
        $secDns  = EuridXml::element($parser, '//epp:response/epp:extension/secDNS:infData');

        $transferCode = null;
        if ($rfc->authInfo !== null && $rfc->authInfo !== '') {
            $transferCode = new EuridTransferCode(
                code:       $rfc->authInfo,
                validUntil: $parser->optionalDate(
                    '//epp:response/epp:extension/authInfo:infData/authInfo:validUntil',
                    'authInfo:validUntil',
                ),
            );
        }

        return new self(
            meta: ResponseMeta::fromXmlParser($parser),
            domain: new EuridDomain(
                base:         $rfc,
                extData:      $infData !== null ? self::extDataFrom($parser, $infData) : null,
                transferCode: $transferCode,
                keyData:      $secDns !== null ? SecDnsXml::keyData($parser, $secDns) : [],
                idn:          EuridXml::idnFor($parser, $rfc->name),
            ),
        );
    }

    /**
     * @throws EppParseException If a date or a number is invalid.
     */
    private static function extDataFrom(XmlParser $parser, \DOMElement $infData): EuridDomainExtData
    {
        $date = static fn (string $name): ?\DateTimeImmutable => $parser->optionalDate(
            'dext:' . $name,
            'domain-ext:' . $name,
            $infData,
        );

        return new EuridDomainExtData(
            onHold:                         EuridXml::flag($parser, 'dext:onHold', $infData),
            quarantined:                    EuridXml::flag($parser, 'dext:quarantined', $infData),
            onsiteContacts:                 EuridXml::texts(
                $parser,
                'dext:contact[@type="' . EuridContactType::Onsite->value . '"]',
                $infData,
            ),
            resellerContact:                EuridXml::texts(
                $parser,
                'dext:contact[@type="' . EuridContactType::Reseller->value . '"]',
                $infData,
            )[0] ?? null,
            nsgroups:                       EuridXml::texts($parser, 'dext:nsgroup', $infData),
            keygroup:                       $parser->optionalText('dext:keygroup', $infData),
            registrarReference:             $parser->optionalText('dext:registrarReference', $infData),
            reserved:                       EuridXml::flag($parser, 'dext:reserved', $infData),
            suspended:                      EuridXml::flag($parser, 'dext:suspended', $infData),
            seized:                         EuridXml::flag($parser, 'dext:seized', $infData),
            delayed:                        EuridXml::flag($parser, 'dext:delayed', $infData),
            maxExtensionPeriod:             EuridXml::optionalInt(
                $parser,
                'dext:maxExtensionPeriod',
                'domain-ext:maxExtensionPeriod',
                $infData,
            ),
            registrantCountry:              $parser->optionalText('dext:registrantCountry', $infData),
            registrantCountryOfCitizenship: $parser->optionalText('dext:registrantCountryOfCitizenship', $infData),
            availableDate:                  $date('availableDate'),
            deletionDate:                   $date('deletionDate'),
            scheduledSuspensionDate:        $date('scheduledSuspensionDate'),
            scheduledWithdrawalDate:        $date('scheduledWithdrawalDate'),
        );
    }
}
