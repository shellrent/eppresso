<?php

declare(strict_types=1);

namespace Eppresso\Client;

use Eppresso\Client\Profile\RegistryProfileInterface;
use Eppresso\Client\Profile\VerisignProfile;

/**
 * EPP client for the Verisign shared registry system (.com, .net, .cc, .tv...), over TCP/TLS
 * (overTls()). It is EppClient with the Verisign profile: every object command carries the
 * namestoreExt sub-product of its TLD; IDN creates take an IdnLangExtension. Contacts use
 * dotCOM; pass a NamestoreExtension to a command to choose another sub-product.
 *
 * Not verified on a Verisign environment.
 */
class VerisignClient extends EppClient
{
    protected function profile(): RegistryProfileInterface
    {
        return new VerisignProfile(loginSec: $this->loginSec);
    }
}
