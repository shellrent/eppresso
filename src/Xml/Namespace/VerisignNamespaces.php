<?php

declare(strict_types=1);

namespace Eppresso\Xml\Namespace;

/**
 * Namespace URIs of the Verisign EPP extensions.
 */
final class VerisignNamespaces
{
    /** Namestore Extension: the sub-product (logical registry) of a command, e.g. dotCOM. */
    public const string NAMESTORE_EXT = 'http://www.verisign-grs.com/epp/namestoreExt-1.1';

    /** IDN Language Tag: the language of an IDN registration. */
    public const string IDN_LANG = 'http://www.verisign.com/epp/idnLang-1.0';
}
