<?php

declare(strict_types=1);

namespace Eppresso\Xml\Namespace;

/**
 * Standard EPP namespace URIs defined by IETF RFCs.
 */
final class RfcNamespaces
{
    /** @see RFC 5730 — Extensible Provisioning Protocol (EPP) */
    public const string EPP = 'urn:ietf:params:xml:ns:epp-1.0';

    /** @see RFC 5730 — EPP common elements */
    public const string EPPCOM = 'urn:ietf:params:xml:ns:eppcom-1.0';

    /** @see RFC 5731 — EPP Domain Name Mapping */
    public const string DOMAIN = 'urn:ietf:params:xml:ns:domain-1.0';

    /** @see RFC 5733 — EPP Contact Mapping */
    public const string CONTACT = 'urn:ietf:params:xml:ns:contact-1.0';

    /** @see RFC 5732 — EPP Host Mapping */
    public const string HOST = 'urn:ietf:params:xml:ns:host-1.0';

    /** @see RFC 3915 — Domain Registry Grace Period Mapping */
    public const string RGP = 'urn:ietf:params:xml:ns:rgp-1.0';

    /** @see RFC 5910 — Domain Name System (DNS) Security Extensions Mapping */
    public const string SEC_DNS = 'urn:ietf:params:xml:ns:secDNS-1.1';

    /** @see RFC fee extension — EPP Fee Mapping */
    public const string FEE = 'urn:ietf:params:xml:ns:epp:fee-1.0';

    /** @see RFC 8334 — Launch Phase Mapping */
    public const string LAUNCH = 'urn:ietf:params:xml:ns:launch-1.0';

    /** @see RFC 7848 — Mark and Signed Mark Objects Mapping: signed marks (SMD) */
    public const string SIGNED_MARK = 'urn:ietf:params:xml:ns:signedMark-1.0';

    /** @see RFC 7848 — Mark and Signed Mark Objects Mapping: marks */
    public const string MARK = 'urn:ietf:params:xml:ns:mark-1.0';

    /** @see RFC 9154 — Secure Authorization Information for Transfer (operational practice) */
    public const string SECURE_AUTHINFO_TRANSFER = 'urn:ietf:params:xml:ns:epp:secure-authinfo-transfer-1.0';

    /** @see RFC 9038 — Unhandled Namespaces (operational practice) */
    public const string UNHANDLED_NAMESPACES = 'urn:ietf:params:xml:ns:epp:unhandled-namespaces-1.0';

    /** @see RFC 8807 — Login Security Extension */
    public const string LOGIN_SEC = 'urn:ietf:params:xml:ns:epp:loginSec-1.0';

    /** XML Schema Instance namespace */
    public const string XSI = 'http://www.w3.org/2001/XMLSchema-instance';

    /** XML namespace declarations namespace */
    public const string XMLNS = 'http://www.w3.org/2000/xmlns/';
}
