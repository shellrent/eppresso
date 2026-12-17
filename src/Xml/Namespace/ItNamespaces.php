<?php

declare(strict_types=1);

namespace Eppresso\Xml\Namespace;

/**
 * Registro.it (ccTLD .it) EPP extension namespace URIs.
 */
final class ItNamespaces
{
    /**
     * Contact extension — registrant data (nationalityCode, entityType, regCode),
     * consentForPublishing, and schoolCode (edu.it).
     *
     * Schema: extcon-1.0.xsd
     */
    public const string EXTCON = 'http://www.nic.it/ITNIC-EPP/extcon-1.0';

    /**
     * Domain extension — status messages, IDN remapping (remappedIdnData),
     * Trade Transfer, chgStatusMsgData.
     *
     * Schema: extdom-2.0.xsd
     */
    public const string EXTDOM = 'http://www.nic.it/ITNIC-EPP/extdom-2.0';

    /**
     * EPP error detail extension — reasonCode, wrongValue.
     *
     * Schema: extepp-2.0.xsd
     */
    public const string EXTEPP = 'http://www.nic.it/ITNIC-EPP/extepp-2.0';

    /**
     * DNSSEC extension for .it (DNSSEC-accredited registrars only).
     *
     * Schema: extsecDNS-1.0.xsd
     */
    public const string EXTSEC_DNS = 'http://www.nic.it/ITNIC-EPP/extsecDNS-1.0';
}
