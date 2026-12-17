<?php

declare(strict_types=1);

namespace Eppresso\Xml\Eurid;

use Eppresso\Command\Contact\Dto\Eurid\EuridContactCreateData;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactUpdateData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainCreateData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainDeleteData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainTransferData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainUpdateData;
use Eppresso\Enum\Eurid\EuridContactType;
use Eppresso\Enum\Eurid\EuridDomainDeleteMode;
use Eppresso\Enum\TransferOp;
use Eppresso\Model\Nameserver;
use Eppresso\Model\SecDns\SecDnsData;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\SecDnsXml;
use Eppresso\Xml\XmlBuilder;

/**
 * Builds the <extension> XML blocks specific to EURid (.eu) EPP commands.
 *
 * Elements follow the sequence of contact-ext-1.4.xsd and domain-ext-2.6.xsd. Each method
 * returns an <extension> DOMElement ready to be appended to the <command> element, or null
 * when no extension is required.
 */
final class EuridExtensionBuilder
{
    /**
     * Builds <extension><contact-ext:create>: type, vat, lang, whoisEmail, naturalPerson,
     * countryOfCitizenship.
     */
    public static function buildContactCreate(\DOMDocument $doc, EuridContactCreateData $data): \DOMElement
    {
        $extension = $doc->createElement('extension');
        $create    = $extension->appendChild(self::contactExt($doc, 'create'));

        self::appendContactExt($doc, $create, 'type', $data->type->value);
        self::appendContactExt($doc, $create, 'vat', $data->vat);
        self::appendContactExt($doc, $create, 'lang', $data->lang);
        self::appendContactExt($doc, $create, 'whoisEmail', $data->whoisEmail);
        self::appendContactExt($doc, $create, 'naturalPerson', $data->naturalPerson ? 'true' : 'false');
        self::appendContactExt($doc, $create, 'countryOfCitizenship', $data->countryOfCitizenship);

        return $extension;
    }

    /**
     * Builds <extension><contact-ext:update><contact-ext:chg>: vat, lang, whoisEmail,
     * naturalPerson, countryOfCitizenship. Always sent, with an empty chg when no EURid field
     * changes, as in the official EURid examples (contact-update01, 02).
     */
    public static function buildContactUpdate(\DOMDocument $doc, EuridContactUpdateData $data): \DOMElement
    {
        $extension = $doc->createElement('extension');
        $update    = $extension->appendChild(self::contactExt($doc, 'update'));
        $chg       = $update->appendChild(self::contactExt($doc, 'chg'));

        $naturalPerson = $data->newNaturalPerson === null ? null : ($data->newNaturalPerson ? 'true' : 'false');

        self::appendContactExt($doc, $chg, 'vat', $data->newVat);
        self::appendContactExt($doc, $chg, 'lang', $data->newLang);
        self::appendContactExt($doc, $chg, 'whoisEmail', $data->newWhoisEmail);
        self::appendContactExt($doc, $chg, 'naturalPerson', $naturalPerson);
        self::appendContactExt($doc, $chg, 'countryOfCitizenship', $data->newCountryOfCitizenship);

        return $extension;
    }

    /**
     * Builds <extension> with <domain-ext:create> (contacts, nsgroups, keygroup,
     * registrarReference) and <secDNS:create> (keys). Returns null when neither is needed.
     */
    public static function buildDomainCreate(\DOMDocument $doc, EuridDomainCreateData $data): ?\DOMElement
    {
        if (!$data->hasExtension() && $data->keyData === []) {
            return null;
        }

        $extension = $doc->createElement('extension');

        if ($data->hasExtension()) {
            $create = $extension->appendChild(self::domainExt($doc, 'create'));
            self::appendGroups(
                $doc,
                $create,
                $data->onsiteContacts,
                $data->resellerContact,
                $data->nsgroups,
                $data->keygroup,
            );
            self::appendDomainExt($doc, $create, 'registrarReference', $data->registrarReference);
        }

        self::appendKeys($doc, $extension, $data->keyData);

        return $extension;
    }

    /**
     * Builds <extension> with <domain-ext:update> (add, rem and chg with registrarReference)
     * and <secDNS:update> (keys). Returns null when nothing changes in either.
     */
    public static function buildDomainUpdate(\DOMDocument $doc, EuridDomainUpdateData $data): ?\DOMElement
    {
        $hasAdd = $data->hasExtensionAdd();
        $hasRem = $data->hasExtensionRem();
        $hasChg = $data->newRegistrarReference !== null;

        if (!$hasAdd && !$hasRem && !$hasChg && $data->secDns === null) {
            return null;
        }

        $extension = $doc->createElement('extension');
        SecDnsXml::appendUpdate($doc, $extension, $data->secDns);
        if (!$hasAdd && !$hasRem && !$hasChg) {
            return $extension;
        }

        $update = $extension->insertBefore(self::domainExt($doc, 'update'), $extension->firstChild);

        if ($hasAdd) {
            self::appendGroups(
                $doc,
                $update->appendChild(self::domainExt($doc, 'add')),
                $data->addOnsiteContacts,
                $data->addResellerContact,
                $data->addNsgroups,
                $data->addKeygroup,
            );
        }

        if ($hasRem) {
            self::appendGroups(
                $doc,
                $update->appendChild(self::domainExt($doc, 'rem')),
                $data->remOnsiteContacts,
                $data->remResellerContact,
                $data->remNsgroups,
                $data->remKeygroup,
            );
        }

        if ($hasChg) {
            $chg = $update->appendChild(self::domainExt($doc, 'chg'));
            self::appendDomainExt($doc, $chg, 'registrarReference', $data->newRegistrarReference);
        }

        return $extension;
    }

    /**
     * Builds <extension><domain-ext:delete> with schedule/delDate (in UTC) or cancel. Returns
     * null for an immediate delete, which is a plain domain:delete.
     */
    public static function buildDomainDelete(\DOMDocument $doc, EuridDomainDeleteData $data): ?\DOMElement
    {
        if ($data->mode === EuridDomainDeleteMode::Immediate) {
            return null;
        }

        $extension = $doc->createElement('extension');
        $delete    = $extension->appendChild(self::domainExt($doc, 'delete'));

        if ($data->mode === EuridDomainDeleteMode::CancelScheduled || $data->deletionDate === null) {
            $delete->appendChild(self::domainExt($doc, 'cancel'));

            return $extension;
        }

        $schedule = $delete->appendChild(self::domainExt($doc, 'schedule'));
        self::appendDomainExt(
            $doc,
            $schedule,
            'delDate',
            self::utcDateTime($data->deletionDate),
        );

        return $extension;
    }

    /**
     * Builds <extension><domain-ext:transfer><domain-ext:request>: registrant, contacts
     * (billing, tech, on-site, reseller), ns, nsgroups, keygroup and registrarReference, in the
     * order of domain-ext-2.6.xsd. Returns null for a query, which has no extension.
     */
    public static function buildDomainTransfer(\DOMDocument $doc, EuridDomainTransferData $data): ?\DOMElement
    {
        if ($data->op !== TransferOp::Request) {
            return null;
        }

        $extension = $doc->createElement('extension');
        $transfer  = $extension->appendChild(self::domainExt($doc, 'transfer'));
        $request   = $transfer->appendChild(self::domainExt($doc, 'request'));

        self::appendDomainExt($doc, $request, 'registrant', $data->registrant);
        if ($data->billingContact !== null) {
            self::appendContact($doc, $request, $data->billingContact, EuridContactType::Billing);
        }
        foreach ($data->techContacts as $handle) {
            self::appendContact($doc, $request, $handle, EuridContactType::Tech);
        }

        self::appendGroups($doc, $request, $data->onsiteContacts, $data->resellerContact, [], null);

        if ($data->nameservers !== []) {
            $ns = $request->appendChild(self::domainExt($doc, 'ns'));
            foreach ($data->nameservers as $nameserver) {
                $ns->appendChild(self::hostAttr($doc, $nameserver));
            }
        }

        foreach ($data->nsgroups as $nsgroup) {
            self::appendDomainExt($doc, $request, 'nsgroup', $nsgroup);
        }
        self::appendDomainExt($doc, $request, 'keygroup', $data->keygroup);
        self::appendDomainExt($doc, $request, 'registrarReference', $data->registrarReference);

        self::appendKeys($doc, $extension, $data->keyData);

        return $extension;
    }

    /**
     * Appends <secDNS:create> with the keys (Key Data Interface), if any.
     *
     * @param array<\Eppresso\Model\SecDns\KeyData> $keyData
     */
    private static function appendKeys(\DOMDocument $doc, \DOMElement $extension, array $keyData): void
    {
        if ($keyData !== []) {
            SecDnsXml::appendCreate($doc, $extension, new SecDnsData(keyData: $keyData));
        }
    }

    /**
     * A domain:hostAttr with the name and the glue records (ip always explicit).
     */
    private static function hostAttr(\DOMDocument $doc, string|Nameserver $nameserver): \DOMElement
    {
        $hostAttr = $doc->createElementNS(RfcNamespaces::DOMAIN, 'domain:hostAttr');
        $name     = is_string($nameserver) ? $nameserver : $nameserver->hostName;
        $hostAttr->appendChild(XmlBuilder::textElementNS($doc, RfcNamespaces::DOMAIN, 'domain:hostName', $name));

        foreach (is_string($nameserver) ? [] : $nameserver->addresses as $address) {
            $addr = XmlBuilder::textElementNS($doc, RfcNamespaces::DOMAIN, 'domain:hostAddr', $address->address);
            $addr->setAttribute('ip', $address->type->value);
            $hostAttr->appendChild($addr);
        }

        return $hostAttr;
    }

    /**
     * Appends the contact, nsgroup and keygroup elements shared by create, add and rem.
     *
     * @param array<string> $onsiteContacts
     * @param array<string> $nsgroups
     */
    private static function appendGroups(
        \DOMDocument $doc,
        \DOMNode $parent,
        array $onsiteContacts,
        ?string $resellerContact,
        array $nsgroups,
        ?string $keygroup,
    ): void {
        foreach ($onsiteContacts as $handle) {
            self::appendContact($doc, $parent, $handle, EuridContactType::Onsite);
        }

        if ($resellerContact !== null) {
            self::appendContact($doc, $parent, $resellerContact, EuridContactType::Reseller);
        }

        foreach ($nsgroups as $nsgroup) {
            self::appendDomainExt($doc, $parent, 'nsgroup', $nsgroup);
        }

        self::appendDomainExt($doc, $parent, 'keygroup', $keygroup);
    }

    private static function appendContact(
        \DOMDocument $doc,
        \DOMNode $parent,
        string $handle,
        EuridContactType $type,
    ): void {
        $contact = XmlBuilder::textElementNS($doc, EuridNamespaces::DOMAIN_EXT, 'domain-ext:contact', $handle);
        $contact->setAttribute('type', $type->value);
        $parent->appendChild($contact);
    }

    /**
     * A dateTime in UTC as EURid writes it (2024-02-28T00:00:00.0Z): milliseconds without the
     * trailing zeros, at least one digit.
     */
    private static function utcDateTime(\DateTimeImmutable $date): string
    {
        $utc      = $date->setTimezone(new \DateTimeZone('UTC'));
        $fraction = rtrim($utc->format('v'), '0');

        return $utc->format('Y-m-d\TH:i:s') . '.' . ($fraction === '' ? '0' : $fraction) . 'Z';
    }

    private static function contactExt(\DOMDocument $doc, string $name): \DOMElement
    {
        return $doc->createElementNS(EuridNamespaces::CONTACT_EXT, 'contact-ext:' . $name);
    }

    private static function domainExt(\DOMDocument $doc, string $name): \DOMElement
    {
        return $doc->createElementNS(EuridNamespaces::DOMAIN_EXT, 'domain-ext:' . $name);
    }

    private static function appendContactExt(\DOMDocument $doc, \DOMNode $parent, string $name, ?string $value): void
    {
        if ($value !== null) {
            $parent->appendChild(
                XmlBuilder::textElementNS($doc, EuridNamespaces::CONTACT_EXT, 'contact-ext:' . $name, $value),
            );
        }
    }

    private static function appendDomainExt(\DOMDocument $doc, \DOMNode $parent, string $name, ?string $value): void
    {
        if ($value !== null) {
            $parent->appendChild(
                XmlBuilder::textElementNS($doc, EuridNamespaces::DOMAIN_EXT, 'domain-ext:' . $name, $value),
            );
        }
    }
}
