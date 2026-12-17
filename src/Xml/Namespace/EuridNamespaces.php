<?php

declare(strict_types=1);

namespace Eppresso\Xml\Namespace;

/**
 * EURid-specific EPP extension namespace URIs.
 */
final class EuridNamespaces
{
    /** Contact extension (type, naturalPerson, lang, VAT, citizenship, domain flags in info) */
    public const string CONTACT_EXT = 'http://www.eurid.eu/xml/epp/contact-ext-1.4';

    /** Domain extension (on-site contacts, nsgroup, keygroup, registrar reference, delete schedule, transfer) */
    public const string DOMAIN_EXT = 'http://www.eurid.eu/xml/epp/domain-ext-2.6';

    /** Name server group object */
    public const string NSGROUP = 'http://www.eurid.eu/xml/epp/nsgroup-1.1';

    /** DNSSEC key group object */
    public const string KEYGROUP = 'http://www.eurid.eu/xml/epp/keygroup-1.1';

    /** DNS quality score */
    public const string DNS_QUALITY = 'http://www.eurid.eu/xml/epp/dnsQuality-2.0';

    /** Transfer authorization code management */
    public const string AUTH_INFO = 'http://www.eurid.eu/xml/epp/authInfo-1.1';

    /** Structured poll data */
    public const string POLL = 'http://www.eurid.eu/xml/epp/poll-1.2';

    /** IDN mapping extension */
    public const string IDN = 'http://www.eurid.eu/xml/epp/idn-1.0';

    /** Homoglyph domain blocking */
    public const string HOMOGLYPH = 'http://www.eurid.eu/xml/epp/homoglyph-1.0';

    /** Registrar account balance query */
    public const string REGISTRAR_FINANCE = 'http://www.eurid.eu/xml/epp/registrarFinance-1.0';

    /** Registrar rate limiting / hit points */
    public const string REGISTRAR_HIT_POINTS = 'http://www.eurid.eu/xml/epp/registrarHitPoints-1.0';

    /** Registration limits query */
    public const string REGISTRATION_LIMIT = 'http://www.eurid.eu/xml/epp/registrationLimit-1.1';

    /** DNSSEC eligibility info */
    public const string DNSSEC_ELIGIBILITY = 'http://www.eurid.eu/xml/epp/dnssecEligibility-1.0';

    /** EURid common shared elements */
    public const string EURIDCOM = 'http://www.eurid.eu/xml/epp/euridcom-1.0';
}
