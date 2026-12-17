<?php

declare(strict_types=1);

namespace Eppresso\Command\It;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Domain\Dto\It\ItDomainCreateData;
use Eppresso\Model\Nameserver;
use Eppresso\Model\SecDns\SecDnsData;
use Eppresso\Response\It\ItDomainCreateResponse;
use Eppresso\Validator\It\ItDomainValidator;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\SecDnsXml;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * Registro.it domain:create command (Technical Guidelines v4.0, §3.1.2).
 *
 * - Nameservers use <domain:hostAttr> (not <domain:hostObj>), 2 to 6 of them.
 * - Only the Registrant: v4.0 removed admin and tech contacts, and billing contacts were never
 *   supported (reason code 9089).
 * - The domain authInfo is required, 8 to 32 characters (§6.11).
 * - Glue only for subordinate name servers: one IPv4 and at most one IPv6 address (§6.11).
 * - No extdom extension in the request; the response may carry extdom:remappedIdnData.
 * - A signed domain carries one DS record in secDNS:create (§5.5, DNSSEC-accredited Registrars).
 *
 * Note: The .it server typically responds with result code 1001 (action pending)
 * after a successful domain:create, as the domain undergoes an async DNS check.
 *
 * @extends AbstractCommand<ItDomainCreateResponse>
 */
final class ItDomainCreate extends AbstractCommand
{
    /** Guidelines v4.0 §6.11, MIN_NS. */
    public const int MIN_NAMESERVERS = ItDomainValidator::MIN_NAMESERVERS;

    /** Guidelines v4.0 §6.11, MAX_NS. */
    public const int MAX_NAMESERVERS = ItDomainValidator::MAX_NAMESERVERS;

    /** Guidelines v4.0 §6.11, MIN_PWAUTHINFO_LENGTH. */
    public const int MIN_AUTH_INFO_LENGTH = ItDomainValidator::MIN_AUTH_INFO_LENGTH;

    /** Guidelines v4.0 §6.11, MAX_PWAUTHINFO_LENGTH. */
    public const int MAX_AUTH_INFO_LENGTH = ItDomainValidator::MAX_AUTH_INFO_LENGTH;

    /**
     * @throws \InvalidArgumentException If .it mandatory domain:create constraints are not satisfied.
     */
    public function __construct(public readonly ItDomainCreateData $data)
    {
        parent::__construct();

        $base = $this->data->base;
        if ($base->adminContact !== null || $base->techContact !== null || $base->billingContact !== null) {
            throw new \InvalidArgumentException(
                'Registro.it domain:create accepts only the Registrant: Guidelines v4.0 removed admin and tech '
                . 'contacts, and billing contacts are not supported (reason code 9089).',
            );
        }

        $nameservers = count($base->nameservers);
        if ($nameservers < self::MIN_NAMESERVERS || $nameservers > self::MAX_NAMESERVERS) {
            throw new \InvalidArgumentException(sprintf(
                'Registro.it domain:create requires %d to %d nameservers, %d given.',
                self::MIN_NAMESERVERS,
                self::MAX_NAMESERVERS,
                $nameservers,
            ));
        }

        ItDomainValidator::assertNameservers(
            $base->name,
            array_map(
                static fn (string|Nameserver $ns): Nameserver => is_string($ns) ? new Nameserver($ns) : $ns,
                $base->nameservers,
            ),
            'domain:create',
        );
        ItDomainValidator::assertAuthInfo($base->authInfo, 'domain:create');
        if ($this->data->dsData !== null) {
            ItDomainValidator::assertDsData([$this->data->dsData], 'domain:create');
        }
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $create = $dom->createElement('create');
        $command->appendChild($create);

        $domainCreate = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:create');
        $create->appendChild($domainCreate);

        $domainCreate->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $this->data->base->name),
        );

        $periodEl = XmlBuilder::textElementNS(
            $dom,
            RfcNamespaces::DOMAIN,
            'domain:period',
            $this->data->base->period->toXmlValue(),
        );
        $periodEl->setAttribute('unit', $this->data->base->period->unit->value);
        $domainCreate->appendChild($periodEl);

        $nsEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:ns');
        $domainCreate->appendChild($nsEl);
        $this->appendNameservers($dom, $nsEl, $this->data->base->nameservers);

        $domainCreate->appendChild(
            XmlBuilder::textElementNS(
                $dom,
                RfcNamespaces::DOMAIN,
                'domain:registrant',
                $this->data->base->requireRegistrant(),
            ),
        );

        // authInfo is mandatory in the schema; an empty value is sent as <pw/>.
        $authInfoEl = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:authInfo');
        $domainCreate->appendChild($authInfoEl);
        $authInfoEl->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:pw', $this->data->base->authInfo),
        );

        if ($this->data->dsData !== null) {
            $extension = $dom->createElement('extension');
            $command->appendChild($extension);
            SecDnsXml::appendCreate($dom, $extension, new SecDnsData([$this->data->dsData]));
        }

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    /**
     * Appends nameserver elements. For .it, only hostAttr format is used: a string is sent as a
     * hostAttr with only the host name.
     *
     * @param array<string|Nameserver> $nameservers
     */
    private function appendNameservers(\DOMDocument $dom, \DOMElement $parent, array $nameservers): void
    {
        foreach ($nameservers as $ns) {
            if (is_string($ns)) {
                $hostAttr = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:hostAttr');
                $parent->appendChild($hostAttr);
                $hostAttr->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:hostName', $ns));
            } else {
                $hostAttr = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:hostAttr');
                $parent->appendChild($hostAttr);
                $hostAttr->appendChild(
                    XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:hostName', $ns->hostName),
                );
                foreach ($ns->addresses as $addr) {
                    $addrEl = XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:hostAddr', $addr->address);
                    $addrEl->setAttribute('ip', $addr->type->value);
                    $hostAttr->appendChild($addrEl);
                }
            }
        }
    }

    public function parseResponse(XmlParser $parser): ItDomainCreateResponse
    {
        return ItDomainCreateResponse::fromXmlParser($parser);
    }
}
