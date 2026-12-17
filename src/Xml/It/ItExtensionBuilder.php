<?php

declare(strict_types=1);

namespace Eppresso\Xml\It;

use Eppresso\Model\It\ItRegistrantData;
use Eppresso\Xml\Namespace\ItNamespaces;
use Eppresso\Xml\XmlBuilder;

/**
 * Builds the <extension> XML blocks specific to Registro.it (.it) EPP commands.
 *
 * Each method returns a <extension> DOMElement ready to be appended to the
 * <command> element, or null when no extension is required.
 */
final class ItExtensionBuilder
{
    /**
     * Builds the <extension><extcon:create> block for the .it contact:create command.
     *
     * consentForPublishing and the Registrant data are mandatory (Guidelines v4.0, §3.1.1.1);
     * schoolCode is included only when it is not null (edu.it).
     *
     * @param \DOMDocument     $doc                  The document to create elements in.
     * @param bool             $consentForPublishing Whether the contact consents to WHOIS publishing.
     * @param ItRegistrantData $registrant           Registrant data.
     * @return \DOMElement The <extension> element containing <extcon:create>.
     */
    public static function buildContactCreate(
        \DOMDocument $doc,
        bool $consentForPublishing,
        ItRegistrantData $registrant,
    ): \DOMElement {
        $extension = $doc->createElement('extension');

        $extconCreate = $doc->createElementNS(ItNamespaces::EXTCON, 'extcon:create');
        $extension->appendChild($extconCreate);

        $extconCreate->appendChild(
            XmlBuilder::textElementNS(
                $doc,
                ItNamespaces::EXTCON,
                'extcon:consentForPublishing',
                $consentForPublishing ? 'true' : 'false',
            ),
        );

        $extconCreate->appendChild(self::buildRegistrantElement($doc, $registrant));

        return $extension;
    }

    /**
     * Builds the <extension><extcon:update> block for the .it contact:update command.
     *
     * Only consentForPublishing can change: the Registrant data cannot be modified after
     * create (Guidelines v4.0, §3.2.1). Returns null when it does not change.
     *
     * @param \DOMDocument $doc                  The document to create elements in.
     * @param bool|null    $consentForPublishing New consent value; null = not included.
     * @return \DOMElement|null The <extension> element, or null if no extension data.
     */
    public static function buildContactUpdate(\DOMDocument $doc, ?bool $consentForPublishing): ?\DOMElement
    {
        if ($consentForPublishing === null) {
            return null;
        }

        $extension = $doc->createElement('extension');

        $extconUpdate = $doc->createElementNS(ItNamespaces::EXTCON, 'extcon:update');
        $extension->appendChild($extconUpdate);

        $extconUpdate->appendChild(
            XmlBuilder::textElementNS(
                $doc,
                ItNamespaces::EXTCON,
                'extcon:consentForPublishing',
                $consentForPublishing ? 'true' : 'false',
            ),
        );

        return $extension;
    }

    /**
     * Builds the <extension><extdom:create> block for the .it domain:create command.
     *
     * Per Registro.it Technical Guidelines v4.0, domain:create does not require
     * an extdom extension. This method returns null.
     *
     * @param \DOMDocument $doc The document to create elements in.
     * @return null No extension is needed for basic .it domain:create.
     */
    public static function buildDomainCreate(\DOMDocument $doc): null
    {
        // No extdom extension required for domain:create in .it.
        return null;
    }

    /**
     * Builds the <extension><extdom:update> block for the .it domain:update command.
     *
     * Per Registro.it Technical Guidelines v4.0, basic domain:update does not require
     * an extdom extension. Trade Transfer and RGP restore require separate handling.
     * This method returns null for basic updates.
     *
     * @param \DOMDocument $doc The document to create elements in.
     * @return null No extension is needed for basic .it domain:update.
     */
    public static function buildDomainUpdate(\DOMDocument $doc): null
    {
        // No extdom extension required for basic domain:update in .it.
        return null;
    }

    /**
     * Builds the <extcon:registrant> element with nationalityCode, entityType, regCode,
     * and optionally schoolCode (for edu.it Registrants).
     */
    private static function buildRegistrantElement(
        \DOMDocument $doc,
        ItRegistrantData $registrant,
    ): \DOMElement {
        $regEl = $doc->createElementNS(ItNamespaces::EXTCON, 'extcon:registrant');

        $regEl->appendChild(
            XmlBuilder::textElementNS(
                $doc,
                ItNamespaces::EXTCON,
                'extcon:nationalityCode',
                $registrant->nationalityCode,
            ),
        );
        $regEl->appendChild(
            XmlBuilder::textElementNS(
                $doc,
                ItNamespaces::EXTCON,
                'extcon:entityType',
                (string) $registrant->entityType->value,
            ),
        );
        $regEl->appendChild(
            XmlBuilder::textElementNS($doc, ItNamespaces::EXTCON, 'extcon:regCode', $registrant->regCode),
        );

        if ($registrant->schoolCode !== null) {
            $regEl->appendChild(
                XmlBuilder::textElementNS($doc, ItNamespaces::EXTCON, 'extcon:schoolCode', $registrant->schoolCode),
            );
        }

        return $regEl;
    }
}
