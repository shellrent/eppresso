<?php

declare(strict_types=1);

namespace Eppresso\Command\Session;

use Eppresso\Command\AbstractCommand;
use Eppresso\Response\Session\LogoutResponse;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP <logout> command — terminates the current EPP session.
 *
 * @extends AbstractCommand<LogoutResponse>
 */
final class Logout extends AbstractCommand
{
    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom = $builder->getDocument();
        $command = $builder->getCommandElement();

        $command->appendChild($dom->createElement('logout'));
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): LogoutResponse
    {
        return LogoutResponse::fromXmlParser($parser);
    }
}
