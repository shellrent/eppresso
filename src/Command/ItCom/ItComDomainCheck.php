<?php

declare(strict_types=1);

namespace Eppresso\Command\ItCom;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCheckData;
use Eppresso\Response\ItCom\ItComDomainCheckResponse;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\LaunchXml;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * .it.com domain:check command with optional fee-1.0 check extension.
 *
 * @extends AbstractCommand<ItComDomainCheckResponse>
 */
final class ItComDomainCheck extends AbstractCommand
{
    public function __construct(public readonly ItComDomainCheckData $data)
    {
        parent::__construct();
    }

    public function isRetrySafe(): bool
    {
        return true;
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $check = $dom->createElement('check');
        $command->appendChild($check);

        $domainCheck = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:check');
        $check->appendChild($domainCheck);

        foreach ($this->data->names as $name) {
            $domainCheck->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $name));
        }

        if ($this->data->feeCommands !== [] || $this->data->launch !== null) {
            $extension = $dom->createElement('extension');
            $command->appendChild($extension);
            if ($this->data->launch !== null) {
                LaunchXml::appendCheck($dom, $extension, $this->data->launch);
            }
            FeeXml::appendCheck($dom, $extension, $this->data->feeCommands, $this->data->feeCurrency);
        }

        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): ItComDomainCheckResponse
    {
        return ItComDomainCheckResponse::fromXmlParser($parser);
    }
}
