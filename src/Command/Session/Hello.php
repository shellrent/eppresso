<?php

declare(strict_types=1);

namespace Eppresso\Command\Session;

use Eppresso\Xml\XmlBuilder;

/**
 * EPP <hello> command — requests a <greeting> from the server.
 *
 * The <hello> element sits directly inside <epp>, outside any <command>
 * wrapper, and therefore carries no clTRID. It may be sent at any time to
 * refresh server information or keep the connection alive. The server answers with a
 * <greeting>, not a <response>, so it is not a CommandInterface: send it with the clients'
 * hello() or keepAlive().
 *
 * RFC 5730 §2.9.1
 */
final class Hello
{
    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $builder->appendHello();
        return $builder->toXml();
    }
}
